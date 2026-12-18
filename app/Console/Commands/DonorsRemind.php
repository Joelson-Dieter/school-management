<?php

namespace App\Console\Commands;

use App\Models\DonorCommunication;
use App\Models\Income;
use App\Models\User;
use App\Support\ExpenseNotices;
use Illuminate\Console\Command;

class DonorsRemind extends Command
{
    protected $signature = 'donors:remind';

    protected $description = 'Remind relationship managers about follow-ups, and the bursar about overdue pledge instalments';

    public function handle(): int
    {
        $sent = 0;

        $follow = DonorCommunication::with('payer')->where('follow_up_done', false)->whereNotNull('follow_up_on')->whereDate('follow_up_on', '<=', today())->get()
            ->groupBy(fn ($c) => $c->payer?->manager_id ?: $c->created_by);

        foreach (User::whereIn('id', $follow->keys()->filter())->whereNull('disabled_at')->get() as $user) {
            $n = $follow->get($user->id)->count();

            ExpenseNotices::email(collect([$user]), 'Donor follow-ups due', "{$n} donor " . ($n === 1 ? 'follow-up is' : 'follow-ups are') . " due or overdue:\n" . route('donors.index', ['followups' => 1]));
            $sent++;
        }

        $overdue = Income::whereNotNull('pledge_id')->whereIn('status', ['expected', 'partial'])->whereDate('due_date', '<', today())->count();

        if ($overdue > 0) {
            $to = User::whereNull('disabled_at')->whereHas('roles', fn ($q) => $q->whereIn('name', ['bursar', 'fundraiser']))->get();

            ExpenseNotices::email($to, 'Pledge payments overdue', "{$overdue} pledge " . ($overdue === 1 ? 'instalment is' : 'instalments are') . " past its date:\n" . route('pledges.index', ['overdue' => 1]));
            $sent++;
        }

        $this->info($sent ? "{$sent} reminders queued." : 'Nothing is due.');

        return self::SUCCESS;
    }
}