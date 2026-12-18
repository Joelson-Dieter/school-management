<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class Audit
{
    /** event => [label, badge class] */
    public const EVENTS = [
        'created'        => ['Created', 'sm-badge-graduated'],
        'updated'        => ['Changed', 'sm-badge-transferred'],
        'deleted'        => ['Deleted', 'sm-badge-active'],
        'login'          => ['Signed in', 'sm-badge-suspended'],
        'logout'         => ['Signed out', 'sm-badge-suspended'],
        'login_failed'   => ['Failed sign-in', 'sm-badge-active'],
        'password_reset' => ['Password reset', 'sm-badge-transferred'],
        'roles'          => ['Roles changed', 'sm-badge-transferred'],
        'export'         => ['Export', 'sm-badge-transferred'],
        'security_check' => ['Security check', 'sm-badge-suspended'],
        'case_view'      => ['Welfare case opened', 'sm-badge-suspended'],
        'case_export'    => ['Welfare case exported', 'sm-badge-active'],
            'freeze'          => ['Report cards frozen', 'sm-badge-active'],
        'override'        => ['Report card correction', 'sm-badge-transferred'],
        'freeze_mismatch' => ['Frozen data changed', 'sm-badge-active'],
        'board'           => ['Board portal', 'sm-badge-transferred'],
    ];

    /* ================================================================
     |  Recording changes to records
     * ================================================================ */

    public static function model(string $event, Model $model): void
    {
        if (! config('audit.enabled', true)) {
            return;
        }

        $options = config('audit.models.' . get_class($model));

        if (! is_array($options) || ! in_array($event, $options['events'] ?? ['created', 'updated', 'deleted'], true)) {
            return;
        }

        try {
            $hidden  = array_merge(['password', 'remember_token'], $options['hidden'] ?? []);
            $ignore  = array_merge(['created_at', 'updated_at'], $options['ignore'] ?? []);
            $changes = self::changes($event, $model, $hidden, $ignore);

            if ($event === 'updated' && $changes === []) {
                return;
            }

            self::insert($event, $model, null, $changes);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * A note that is not tied to a change: exports, security checks and so on.
     *
     * @param array|null $actor [user id, name, roles] to use instead of the signed-in person
     */
    public static function note(string $event, string $description, ?Model $subject = null, array $changes = [], ?array $actor = null): void
    {
        if (! config('audit.enabled', true)) {
            return;
        }

        try {
            self::insert($event, $subject, $description, $changes, $actor);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /* ================================================================
     |  Sign-in and role events
     * ================================================================ */

    public static function signedIn($user): void
    {
        try {
            DB::table('users')->where('id', $user->id)->update([
                'last_login_at' => now(),
                'last_login_ip' => self::request()[0],
            ]);
        } catch (Throwable $e) {
            report($e);
        }

        self::note('login', 'Signed in', null, [], [$user->id, $user->name, self::rolesOf($user)]);
    }

    public static function signedOut($user): void
    {
        self::note('logout', 'Signed out', null, [], [$user->id, $user->name, self::rolesOf($user)]);
    }

    public static function signInFailed(string $email): void
    {
        self::note('login_failed', 'Failed sign-in for ' . ($email !== '' ? $email : 'an unknown address'), null, [], [null, 'Visitor', null]);
    }

    public static function roleChange(object $event, string $action): void
    {
        try {
            $model = collect(get_object_vars($event))->first(fn ($v) => $v instanceof Model);

            if (! $model) {
                return;
            }

            $roles = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_has_roles.model_id', $model->getKey())
                ->where('model_has_roles.model_type', get_class($model))
                ->pluck('roles.name')
                ->implode(', ');

            self::note('roles', "Roles {$action} for " . self::label($model) . '. Roles now: ' . ($roles ?: 'none'), $model);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /* ================================================================
     |  Reading
     * ================================================================ */

    /**
     * One readable line for a log row.
     */
    public static function describe(object $row): string
    {
        if (filled($row->description)) {
            return $row->description;
        }

        $type = Str::headline((string) $row->auditable_type);

        return match ($row->event) {
            'created' => "Created {$type}: {$row->label}",
            'updated' => "Changed {$type}: {$row->label}",
            'deleted' => "Deleted {$type}: {$row->label}",
            default   => (self::EVENTS[$row->event][0] ?? ucfirst($row->event)) . ': ' . $row->label,
        };
    }

    public static function label(Model $model): string
    {
        $class = class_basename($model);

        $get = function (string $attribute) use ($model) {
            try {
                $value = $model->getAttribute($attribute);

                return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
            } catch (Throwable) {
                return null;
            }
        };

        $special = match ($class) {
            'Payment'          => ($get('receipt_number') ?: 'Payment') . ($get('amount') ? ' (KES ' . number_format((float) $get('amount'), 2) . ')' : ''),
            'Invoice'          => $get('number'),
            'InvoiceItem'      => ($get('description') ?: 'Invoice line') . ' (invoice ' . $get('invoice_id') . ')',
            'AssessmentResult' => 'Result for learner ' . $get('student_id') . ' in assessment ' . $get('assessment_id'),
            'TimetableEntry'   => 'Timetable slot ' . $get('id'),
            'Expense'          => trim(($get('number') ?: 'Expense') . ' ' . ($get('description') ?: '') . ($get('amount') ? ' (KES ' . number_format((float) $get('amount'), 2) . ')' : '')),
            'ExpenseItem'      => 'Expense line: ' . ($get('description') ?: ''),
            'ExpenseBudget'    => 'Budget, category ' . $get('expense_category_id') . ', term ' . $get('term') . ' ' . $get('year'),
            'AccountTransfer'  => 'Transfer ' . $get('from_method') . ' to ' . $get('to_method') . ' (KES ' . number_format((float) $get('amount'), 2) . ')',
            'Income'           => trim(($get('number') ?: 'Income') . ' ' . ($get('title') ?: '') . ($get('amount') ? ' (KES ' . number_format((float) $get('amount'), 2) . ')' : '')),
            'IncomeReceipt'    => 'Receipt ' . ($get('number') ?: '') . ' (KES ' . number_format((float) $get('amount'), 2) . ')',
            'CapitationRate'   => 'Capitation rate, term ' . $get('term') . ' ' . $get('year'),
            'PayrollRun'       => 'Payroll ' . $get('month') . '/' . $get('year'),
            'RecurringTemplate'   => 'Recurring item: ' . ($get('name') ?: ''),
            'FinancialStatement'  => 'Financial statement, term ' . $get('term') . ' ' . $get('year') . ($get('version') ? ' (version ' . $get('version') . ')' : ' (draft)'),
            'WelfareCase'         => 'Welfare case ' . ($get('number') ?: '#' . $get('id')),
            'WelfareConcern'      => 'Welfare concern ' . ($get('number') ?: '#' . $get('id')),
            'WelfareEntry'        => 'Welfare case note (case ' . $get('case_id') . ')',
            'WelfareAction'       => 'Welfare action: ' . ($get('title') ?: ''),
            'WelfareReferral'     => 'Welfare referral to ' . ($get('agency') ?: ''),
            'LearnerWelfareProfile' => 'Welfare profile of learner ' . $get('student_id'),
            'StockReceipt'        => 'Stock delivery ' . ($get('number') ?: ''),
            'StockTake'           => 'Stock take ' . $get('taken_on'),
            'RecipeItem'          => 'Recipe ingredient (recipe ' . $get('recipe_id') . ')',
            'MenuPlan'            => 'Weekly menu, day ' . $get('weekday'),
            'MealService'         => 'Meal served ' . $get('served_on') . ' (' . $get('servings') . ' servings)',
            'FeedingEnrolment'    => 'Meal enrolment of learner ' . $get('student_id'),
            'DonorCampaign'       => 'Campaign: ' . ($get('name') ?: ''),
            'Pledge'              => 'Pledge ' . ($get('number') ?: '#' . $get('id')) . ': ' . ($get('title') ?: ''),
            'DonorCommunication'  => 'Donor conversation (donor ' . $get('income_payer_id') . ')',
            'SponsorshipProgramme' => 'Sponsorship programme: ' . ($get('name') ?: ''),
            'Sponsorship'         => 'Sponsorship ' . ($get('number') ?: '#' . $get('id')),
            'SponsorshipTerm'     => 'Sponsor due, term ' . $get('term') . ' ' . $get('year'),
            'SponsorshipUpdate'   => 'Sponsor report note, term ' . $get('term') . ' ' . $get('year'),
            'Asset'               => 'Asset ' . ($get('tag') ?: '#' . $get('id')) . ': ' . ($get('name') ?: ''),
            'AssetCategory'       => 'Asset category: ' . ($get('name') ?: ''),
            'AssetLocation'       => 'Asset location: ' . ($get('name') ?: ''),
            'MaintenanceJob'      => 'Maintenance job ' . ($get('number') ?: '#' . $get('id')) . ': ' . ($get('title') ?: ''),
            'MaintenancePlan'     => 'Service plan: ' . ($get('title') ?: ''),
            'AssetVerification'   => 'Asset verification ' . $get('taken_on'),
            'ReportFreeze'        => 'Report freeze, term ' . $get('term') . ' ' . $get('year') . ' (class ' . $get('school_class_id') . ')',
            'ReportOverride'      => 'Report card correction (freeze ' . $get('report_freeze_id') . ')',
            'BoardMember'         => 'Board member (user ' . $get('user_id') . '): ' . ($get('position') ?: ''),
            'BoardDocument'       => 'Board document: ' . ($get('title') ?: ''),
            'TransportVehicle'    => 'School bus: ' . ($get('name') ?: '') . ' (' . $get('reg_no') . ')',
            'TransportStaff'      => 'Transport staff: ' . ($get('name') ?: ''),
            'TransportDocument'   => 'Transport document (' . ($get('type') ?: '') . ')',
            'TransportRoute'      => 'Bus route: ' . ($get('name') ?: ''),
            'TransportEnrolment'  => 'Bus place for learner ' . $get('student_id'),
            'TransportIncident'   => 'Transport incident ' . ($get('number') ?: '#' . $get('id')),
            'TransportBilling'    => 'Transport fee billed, term ' . $get('term') . ' ' . $get('year'),
            'CalendarTerm'        => 'Term ' . $get('term') . ' dates, ' . $get('year'),
            'CalendarEntry'       => 'Calendar: ' . ($get('title') ?: '') . ' (' . $get('starts_on') . ')',
            'RecurringOccurrence' => 'Recurring item ' . ($get('period_label') ?: '') . ' (due ' . $get('due_date') . ')',
            'PayrollRateSet'   => 'Statutory rates: ' . ($get('name') ?: ''),
            'EmployeePayItem'  => 'Pay item for employee ' . $get('employee_id'),
            'EmployeeAdvance'  => 'Salary advance of KES ' . number_format((float) $get('amount'), 2) . ' (employee ' . $get('employee_id') . ')',
            'ReportComment'    => 'Comment for learner ' . $get('student_id') . ', term ' . $get('term') . ' ' . $get('year'),
            'ReportPublication' => 'Report cards, grade ' . $get('school_class_id') . ', term ' . $get('term') . ' ' . $get('year'),
            'PromotionBatch'   => 'Promotion for ' . $get('year'),
            'StudentExit'      => 'Leaving record for learner ' . $get('student_id'),
            default            => null,
        };

        if ($special) {
            return $special;
        }

        $primary = null;

        foreach (['full_name', 'receipt_number', 'number', 'title', 'name', 'staff_no', 'code', 'email', 'admission_no'] as $attribute) {
            if ($primary = $get($attribute)) {
                break;
            }
        }

        $admission = $class === 'Student' ? $get('admission_no') : null;
        $primary ??= '#' . $model->getKey();

        return $admission && $admission !== $primary ? "{$primary} ({$admission})" : $primary;
    }

    public static function prune(?int $days = null): int
    {
        $days ??= (int) config('audit.keep_days', 1095);

        return DB::table('audit_logs')->where('created_at', '<', now()->subDays(max(30, $days)))->delete();
    }

    /* ---------------------------------------------------------------- */

    private static function insert(string $event, ?Model $subject, ?string $description, array $changes, ?array $actor = null): void
    {
        [$userId, $userName, $roles] = $actor ?? self::actor();
        [$ip, $url, $agent]          = self::request();

        DB::table('audit_logs')->insert([
            'user_id'        => $userId,
            'user_name'      => $userName,
            'user_roles'     => $roles ? Str::limit($roles, 98, '') : null,
            'event'          => $event,
            'auditable_type' => $subject ? class_basename($subject) : null,
            'auditable_id'   => $subject?->getKey(),
            'label'          => $subject ? Str::limit(self::label($subject), 250, '') : null,
            'description'    => $description ? Str::limit($description, 495, '') : null,
            'changes'        => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
            'ip'             => $ip,
            'url'            => $url,
            'user_agent'     => $agent,
            'created_at'     => now(),
        ]);
    }

    /**
     * @return array{0: ?int, 1: string, 2: ?string} [user id, name, roles]
     */
    private static function actor(): array
    {
        $user = auth()->user();

        if ($user) {
            return [$user->id, $user->name, self::rolesOf($user)];
        }

        if (app()->runningInConsole()) {
            return [null, 'System (command line or scheduled task)', null];
        }

        if (request()->is('api/*')) {
            return [null, 'System (payment or SMS gateway)', null];
        }

        return [null, 'Visitor', null];
    }

    private static function rolesOf($user): ?string
    {
        try {
            return method_exists($user, 'getRoleNames') ? $user->getRoleNames()->implode(', ') : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string} [ip, page, browser]
     */
    private static function request(): array
    {
        if (app()->runningInConsole()) {
            return [null, 'command line', null];
        }

        $r = request();

        return [
            $r->ip(),
            Str::limit($r->method() . ' /' . ltrim($r->path(), '/'), 250, ''),
            Str::limit((string) $r->userAgent(), 250, ''),
        ];
    }

    private static function changes(string $event, Model $model, array $hidden, array $ignore): array
    {
        $out = [];

        if ($event === 'updated') {
            foreach ($model->getChanges() as $key => $new) {
                if (in_array($key, $ignore, true)) {
                    continue;
                }

                $out[$key] = [
                    'old' => self::value($key, $model->getRawOriginal($key), $hidden),
                    'new' => self::value($key, $new, $hidden),
                ];
            }

            return $out;
        }

        $slot = $event === 'created' ? 'new' : 'old';

        foreach ($model->getAttributes() as $key => $value) {
            if (in_array($key, $ignore, true) || $value === null) {
                continue;
            }

            $out[$key] = [$slot => self::value($key, $value, $hidden)];
        }

        return array_slice($out, 0, 40, true);
    }

    private static function value(string $key, $value, array $hidden)
    {
        if (in_array($key, $hidden, true)) {
            return '***';
        }

        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_array($value) || is_object($value)) {
            $value = json_encode($value);
        }

        return Str::limit((string) $value, 300, '...');
    }
}