<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Carbon;

class AccessReview
{
    public const ROLES = ['admin', 'headteacher', 'bursar', 'teacher', 'parent', 'student'];

    public const STAFF = ['admin', 'headteacher', 'bursar', 'teacher'];

    /** level => [label, badge class] */
    public const LEVELS = [
        'fail' => ['Fix', 'sm-badge-active'],
        'warn' => ['Review', 'sm-badge-transferred'],
        'info' => ['Note', 'sm-badge-suspended'],
        'ok'   => ['Good', 'sm-badge-graduated'],
    ];

    /* ================================================================
     | Accounts
     * ================================================================ */

    /**
     * Staff accounts with their roles and last sign-in.
     */
    public static function staff(): Collection
    {
        return User::role(self::STAFF)
            ->with('roles')
            ->orderBy('name')
            ->get();
    }

    /**
     * What to look at, worst first.
     *
     * @return Collection<int, array{level: string, title: string, detail: string, items: array}>
     */
    public static function findings(): Collection
    {
        $findings = collect();
        $prod = app()->isProduction();
        $staff = self::staff();

        $add = function (
            string $level,
            string $title,
            string $detail,
            array $items = []
        ) use ($findings) {
            $findings->push(compact('level', 'title', 'detail', 'items'));
        };

        $name = fn ($u) => "{$u->name} ({$u->email})";

        if (Route::has('register')) {
            $add(
                $prod ? 'fail' : 'warn',
                'Anyone can create an account on the login page',
                'Public registration is switched on. A new account has no role and sees no school data, but strangers should not be able to create accounts on a school system. Remove the register routes (see the notes under this table).'
            );
        }

        $admins = $staff->filter(
            fn ($u) => $u->hasRole('admin') && ! $u->disabled_at
        );

        if ($admins->count() > 3) {
            $add(
                'warn',
                "{$admins->count()} administrator accounts",
                'Administrators can change anything, including fees and payments. Keep as few as the school really needs.',
                $admins->map($name)->all()
            );
        } else {
            $add(
                'ok',
                "{$admins->count()} administrator " . ($admins->count() === 1 ? 'account' : 'accounts'),
                'A small number of administrators.'
            );
        }

        $testish = $staff->filter(
            fn ($u) => preg_match(
                '/@(school\.test|example\.(com|org|net)|test|localhost)$/i',
                $u->email
            )
        );

        if ($testish->isNotEmpty()) {
            $add(
                $prod ? 'fail' : 'warn',
                'Starter or test accounts exist',
                'Replace these with real people and strong passwords, or delete them, before the system holds real data.',
                $testish->map($name)->all()
            );
        }

        /*
         * Staff accounts that have never signed in.
         * Created more than 14 days ago and not disabled.
         */
        $never = $staff->filter(function ($u) {
            if ($u->disabled_at || $u->last_login_at || ! $u->created_at) {
                return false;
            }

            return Carbon::parse($u->created_at)->lt(now()->subDays(14));
        });

        if ($never->isNotEmpty()) {
            $add(
                'warn',
                'Staff accounts that have never signed in',
                'Created more than 14 days ago and never used. Disable accounts nobody needs.',
                $never->map($name)->all()
            );
        }

        /*
         * Staff accounts inactive for more than 90 days.
         */
        $idle = $staff->filter(function ($u) {
            if ($u->disabled_at || ! $u->last_login_at) {
                return false;
            }

            return Carbon::parse($u->last_login_at)->lt(now()->subDays(90));
        });

        if ($idle->isNotEmpty()) {
            $add(
                'warn',
                'Staff accounts not used for 90 days',
                'Someone may have left. Disable accounts that are no longer needed.',
                $idle->map(function ($u) use ($name) {
                    return $name($u) . ', last sign-in ' .
                        Carbon::parse($u->last_login_at)->format('d M Y');
                })->all()
            );
        }

        $unverified = $staff->filter(
            fn ($u) => ! $u->disabled_at && ! $u->email_verified_at
        );

        if ($unverified->isNotEmpty()) {
            $add(
                'warn',
                'Staff accounts with an unverified email',
                'The portal and dashboard need a verified email, so these people are locked out.',
                $unverified->map($name)->all()
            );
        }

        $noRole = User::doesntHave('roles')->get();

        if ($noRole->isNotEmpty()) {
            $add(
                'warn',
                "{$noRole->count()} accounts with no role",
                'They can sign in but see nothing. Give them a role, or delete the account.',
                $noRole->take(15)->map($name)->all()
            );
        }

        $teacherNoProfile = User::role('teacher')
            ->whereNotIn(
                'id',
                DB::table('teachers')
                    ->whereNotNull('user_id')
                    ->select('user_id')
            )
            ->get();

        if ($teacherNoProfile->isNotEmpty()) {
            $add(
                'warn',
                'Teacher logins with no teacher profile',
                'They have the teacher role but no teacher record, so lesson and assessment pages refuse them.',
                $teacherNoProfile->map($name)->all()
            );
        }

        // Parents and learners.
        $anyLinked = DB::table('guardian_student')
            ->select('user_id');

        $activeLinked = DB::table('guardian_student as g')
            ->join('students as s', 's.id', '=', 'g.student_id')
            ->where('s.status', 'active')
            ->select('g.user_id');

        $orphans = User::role('parent')
            ->whereNotIn('id', $anyLinked)
            ->count();

        $former = User::role('parent')
            ->whereIn('id', $anyLinked)
            ->whereNotIn('id', $activeLinked)
            ->count();

        if ($orphans > 0) {
            $add(
                'info',
                "{$orphans} parent accounts linked to no learner",
                'They sign in to an empty portal. Link them to a learner or delete them.'
            );
        }

        if ($former > 0) {
            $add(
                'info',
                "{$former} parent accounts whose children have all left",
                'They can still open published report cards for those children. Disable them if you do not want that.'
            );
        }

        $learnerLogins = DB::table('students')
            ->whereNotNull('user_id')
            ->where('status', '!=', 'active')
            ->count();

        if ($learnerLogins > 0) {
            $add(
                'warn',
                "{$learnerLogins} learner logins belong to learners who have left",
                'Former learners can still sign in. Remove their logins under Accounts.'
            );
        }

        $disabled = User::whereNotNull('disabled_at')->count();

        if ($disabled > 0) {
            $add(
                'info',
                "{$disabled} disabled accounts",
                'These people cannot sign in.'
            );
        }

        /*
         * Password check.
         * The cached timestamp may be a Carbon object or a string.
         */
        $weak = cache('access.weak');

        if ($weak === null) {
            $add(
                'info',
                'Password check not run yet',
                'Use "Check for weak passwords" below. It tests the administrator, headteacher and bursar accounts against common passwords.'
            );
        } else {
            $checkedAt = isset($weak['at'])
                ? Carbon::parse($weak['at'])->format('d M Y H:i')
                : 'Unknown date';

            $weakUsers = $weak['users'] ?? [];

            if (! empty($weakUsers)) {
                $add(
                    'fail',
                    count($weakUsers) . ' privileged accounts use a weak password',
                    'Checked ' . $checkedAt . '. Ask these people to change their password now.',
                    $weakUsers
                );
            } else {
                $add(
                    'ok',
                    'No common passwords found on privileged accounts',
                    'Checked ' . $checkedAt . '.'
                );
            }
        }

        $order = [
            'fail' => 0,
            'warn' => 1,
            'info' => 2,
            'ok' => 3,
        ];

        return $findings
            ->sortBy(fn ($f) => $order[$f['level']])
            ->values();
    }

    /**
     * Test the most powerful accounts against commonly used passwords.
     *
     * @return array{at: \Illuminate\Support\Carbon, users: array<int, string>}
     */
    public static function weakPasswords(): array
    {
        $common = [
            'password',
            'Password1',
            'Password123',
            'ChangeMe123',
            'changeme',
            'admin123',
            'Admin@123',
            '12345678',
            '123456789',
            'qwerty123',
            'school123',
            'welcome1',
            'letmein123',
        ];

        $weak = [];

        foreach (User::role(['admin', 'headteacher', 'bursar'])->get() as $user) {
            $candidates = array_merge(
                $common,
                [
                    strtolower($user->email),
                    strtolower(strstr($user->email, '@', true) ?: ''),
                ]
            );

            foreach (array_filter($candidates) as $candidate) {
                if (Hash::check($candidate, $user->password)) {
                    $weak[] = "{$user->name} ({$user->email})";
                    break;
                }
            }
        }

        return [
            'at' => now(),
            'users' => $weak,
        ];
    }

    /* ================================================================
     | Who can reach what
     * ================================================================ */

    /**
     * Built from the real routes: rows of area and the roles allowed in,
     * plus what is open to everyone.
     *
     * @return array{rows: Collection, any_user: Collection, public: Collection}
     */
    public static function routeMatrix(): array
    {
        $rows = [];
        $anyUser = [];
        $public = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (str_starts_with($uri, '_') || $uri === 'up') {
                continue;
            }

            $middleware = collect($route->gatherMiddleware())
                ->filter(fn ($m) => is_string($m));

            $auth = $middleware->contains(
                fn ($m) => $m === 'auth' || str_starts_with($m, 'auth:')
            );

            $roleRule = $middleware->first(
                fn ($m) => str_starts_with($m, 'role:')
            );

            $segment = explode('/', $uri)[0] ?: '/';

            if (! $auth) {
                $public[
                    $segment . ' (' . implode('|', array_diff($route->methods(), ['HEAD'])) . ')'
                ][] = $uri;

                continue;
            }

            if (! $roleRule) {
                $anyUser[$segment][] = $uri;
                continue;
            }

            $roles = collect(
                preg_split('/[|,]/', substr($roleRule, 5))
            )
                ->map('trim')
                ->filter()
                ->sort()
                ->values()
                ->all();

            $key = $segment . '||' . implode(',', $roles);

            $rows[$key] ??= [
                'area' => $segment,
                'roles' => $roles,
                'count' => 0,
                'examples' => [],
            ];

            $rows[$key]['count']++;

            if (count($rows[$key]['examples']) < 3) {
                $rows[$key]['examples'][] = $uri;
            }
        }

        return [
            'rows' => collect($rows)
                ->sortBy(fn ($r) => $r['area'] . count($r['roles']))
                ->values(),

            'any_user' => collect($anyUser)
                ->map(fn ($u, $s) => [
                    'area' => $s,
                    'count' => count($u),
                    'examples' => array_slice($u, 0, 3),
                ])
                ->values(),

            'public' => collect($public)
                ->map(fn ($u, $s) => [
                    'area' => $s,
                    'count' => count($u),
                    'examples' => array_slice($u, 0, 3),
                ])
                ->values(),
        ];
    }
}
