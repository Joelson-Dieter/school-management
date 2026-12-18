<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\WelfareAction;
use App\Models\WelfareCase;
use App\Models\WelfareConcern;
use App\Support\ExpenseNotices;
use App\Support\Welfare\Welfare;
use Illuminate\Console\Command;

class WelfareRemind extends Command
{
    protected $signature = 'welfare:remind';

    protected $description = 'Remind case owners about reviews and actions due, and the lead about concerns waiting too long';

    public function handle(): int
    {
        $sent = 0;

        // Reviews and actions due, one short email per person, with no names or details
        $reviews = WelfareCase::with('team')->where('status', '!=', 'closed')->whereDate('review_on', '<=', today()->addDays(3))->get();
        $actions = WelfareAction::with('case')->where('status', 'open')->whereDate('due_on', '<=', today())->whereHas('case', fn ($q) => $q->where('status', '!=', 'closed'))->get();

        $people = $reviews->pluck('owner_id')->merge($actions->pluck('assigned_to'))->filter()->unique();

        foreach (User::whereIn('id', $people)->whereNull('disabled_at')->get() as $user) {
            $r = $reviews->where('owner_id', $user->id)->count();
            $a = $actions->where('assigned_to', $user->id)->count();

            if ($r + $a === 0) {
                continue;
            }

            ExpenseNotices::email(collect([$user]), 'Welfare reviews and actions due',
                ($r ? "{$r} case " . ($r === 1 ? 'review is' : 'reviews are') . " due or overdue.\n" : '') . ($a ? "{$a} " . ($a === 1 ? 'action is' : 'actions are') . " due or overdue.\n" : '')
                . "\nOpen your cases:\n" . route('cases.index', ['mine' => 1]));

            $sent++;
        }

        // Concerns nobody has looked at
        $old = WelfareConcern::where('status', 'new')->where('created_at', '<', now()->subHours((int) config('welfare.triage_hours', 48)))->count();

        if ($old > 0) {
            ExpenseNotices::email(Welfare::topUsers(), 'Welfare concerns are waiting to be reviewed',
                "{$old} " . ($old === 1 ? 'concern has' : 'concerns have') . ' been waiting more than ' . config('welfare.triage_hours', 48) . " hours.\n\n" . route('concerns.index'));

            $sent++;
        }

        $this->info($sent ? "{$sent} reminder emails queued." : 'Nothing is due.');

        return self::SUCCESS;
    }
}