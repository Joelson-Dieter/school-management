<?php

namespace App\Console\Commands;

use App\Support\Audit;
use Illuminate\Console\Command;

class PruneAudit extends Command
{
    protected $signature = 'audit:prune {--days= : Keep this many days (default from config/audit.php)}';

    protected $description = 'Remove audit log entries older than the retention period';

    public function handle(): int
    {
        $removed = Audit::prune($this->option('days') ? (int) $this->option('days') : null);

        $this->info("Removed {$removed} old audit log entries.");

        return self::SUCCESS;
    }
}