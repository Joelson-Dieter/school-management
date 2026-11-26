<?php

namespace App\Console\Commands;

use App\Support\Notify\Notifier;
use App\Support\Notify\NotifySettings;
use App\Support\Notify\Reminders;
use Illuminate\Console\Command;

class QueueFeeReminders extends Command
{
    protected $signature = 'notifications:fee-reminders {--dry-run : Only show who would be reminded} {--force : Run even if automatic reminders are switched off}';

    protected $description = 'Queue fee reminders for learners with overdue or soon-due balances';

    public function handle(): int
    {
        if (! NotifySettings::get('auto_reminders') && ! $this->option('force')) {
            $this->line('Automatic fee reminders are switched off. Nothing to do.');

            return self::SUCCESS;
        }

        $candidates = Reminders::candidates();

        if ($this->option('dry-run')) {
            $this->info($candidates->count() . ' learners would be reminded.');

            return self::SUCCESS;
        }

        $queued = Reminders::queue($candidates);
        $this->info("Queued reminders for {$queued['learners']} learners ({$queued['messages']->count()} messages).");

        Notifier::flush(300);

        return self::SUCCESS;
    }
}