<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class BackupDecrypt extends Command
{
    protected $signature = 'school:backup-decrypt {file : The .sql.gz.enc backup file} {--out= : Where to write the .sql.gz file}';

    protected $description = 'Decrypt an encrypted database backup using BACKUP_PASSPHRASE';

    public function handle(): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->error('That file does not exist.');

            return self::FAILURE;
        }

        $passphrase = (string) config('backup.passphrase');

        if ($passphrase === '') {
            $passphrase = (string) $this->secret('Passphrase');
        }

        $out = $this->option('out') ?: preg_replace('/\.enc$/', '', $file);

        if ($out === $file) {
            $out .= '.decrypted';
        }

        try {
            $bytes = Backup::decrypt($file, $out, $passphrase);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Decrypted ' . number_format($bytes) . " bytes to {$out}");
        $this->line("Restore it with:  gunzip < \"{$out}\" | mysql -u USER -p DATABASE");

        return self::SUCCESS;
    }
}