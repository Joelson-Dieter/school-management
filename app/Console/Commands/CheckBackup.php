<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class CheckBackup extends Command
{
    protected $signature = 'school:backup-check';

    protected $description = 'Email the administrators if there has been no recent good backup';

    public function handle(): int
    {
        if (Backup::checkFresh()) {
            $this->info('Backups are up to date.');

            return self::SUCCESS;
        }

        $this->error('No recent backup. The administrators have been emailed.');

        return self::FAILURE;
    }
}