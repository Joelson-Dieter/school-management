<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class BackupRestoreTest extends Command
{
    protected $signature = 'school:backup-restore-test';

    protected $description = 'Restore the newest backup into a temporary database to prove it works, then remove it';

    public function handle(): int
    {
        $this->info('Restoring the newest backup into a temporary database. This can take a few minutes...');

        $run = Backup::restoreTest();

        $this->line($run->status === 'success' ? 'The restore worked.' : 'The restore FAILED.');
        $this->line((string) $run->message);

        return $run->status === 'success' ? self::SUCCESS : self::FAILURE;
    }
}