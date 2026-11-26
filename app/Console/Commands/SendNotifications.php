<?php

namespace App\Console\Commands;

use App\Support\Notify\Notifier;
use App\Support\Notify\NotifySettings;
use Illuminate\Console\Command;

class SendNotifications extends Command
{
    protected $signature = 'notifications:send {--limit=200 : Most messages to send in one run}';

    protected $description = 'Send queued SMS and email messages that are due';

    public function handle(): int
    {
        NotifySettings::beat();

        $result = Notifier::flush((int) $this->option('limit'));

        if (array_sum($result) > 0) {
            $this->info("Sent {$result['sent']}, failed {$result['failed']}, skipped {$result['skipped']}, still waiting {$result['waiting']}.");
        }

        return self::SUCCESS;
    }
}