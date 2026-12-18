<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'school:backup {--no-files : Back up the database only}';

    protected $description = 'Back up the database and the evidence files';

    public function handle(): int
    {
        $this->info('Backing up...');

        $run = Backup::run('command', ! $this->option('no-files'));

        $this->line("Status: {$run->status}");

        if ($run->db_file) {
            $this->line("Database: {$run->db_file} (" . number_format($run->db_bytes / 1048576, 1) . ' MB' . ($run->db_encrypted ? ', encrypted' : ', NOT encrypted') . ')');
            $this->line("Files: {$run->files_copied} new or changed of {$run->files_total} (" . number_format($run->files_bytes / 1048576, 1) . ' MB)');
            $this->line("Offsite: {$run->offsite}");
        }

        if ($run->message) {
            $this->warn($run->message);
        }

        return $run->isOk() ? self::SUCCESS : self::FAILURE;
    }
}