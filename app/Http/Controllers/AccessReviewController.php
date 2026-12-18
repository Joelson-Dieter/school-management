<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccessReview;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccessReviewController extends Controller
{
    public function index(): View
    {
        $staff = AccessReview::staff();

        return view('system.access', [
            'findings' => AccessReview::findings(),
            'staff'    => $staff,
            'matrix'   => AccessReview::routeMatrix(),
            'roles'    => AccessReview::ROLES,
            'weak'     => Cache::get('access.weak'),
            'stats'    => [
                'staff'    => $staff->count(),
                'admins'   => $staff->filter(fn ($u) => $u->hasRole('admin') && ! $u->disabled_at)->count(),
                'disabled' => $staff->whereNotNull('disabled_at')->count(),
                'parents'  => User::role('parent')->count(),
            ],
        ]);
    }

    public function weak(): RedirectResponse
    {
        $result = AccessReview::weakPasswords();

        Cache::put('access.weak', $result, now()->addDays(7));

        Audit::note('security_check', 'Ran the weak password check on privileged accounts: ' . count($result['users']) . ' found');

        return back()->with($result['users'] ? 'error' : 'success', $result['users']
            ? count($result['users']) . ' privileged accounts use a weak password. See the findings below.'
            : 'No common passwords were found on the administrator, headteacher or bursar accounts.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        if ($user->disabled_at) {
            $user->forceFill(['disabled_at' => null])->save();

            return back()->with('success', "{$user->name} can sign in again.");
        }

        if ($user->hasRole('admin')) {
            $others = User::role('admin')->whereNull('disabled_at')->where('id', '!=', $user->id)->count();

            if ($others === 0) {
                return back()->with('error', 'That is the last active administrator. Make another administrator first.');
            }
        }

        $user->forceFill(['disabled_at' => now()])->save();

        // End any session they have open (works when sessions are stored in the database)
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return back()->with('success', "{$user->name} has been disabled and signed out.");
    }
}