<?php

namespace App\Support;

use App\Models\BackupRun;
use App\Models\NotificationMessage;
use App\Models\User;
use App\Support\Notify\Notifier;
use Carbon\Carbon;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class Backup
{
    private const MAGIC = 'SCHBK1';
    private const CHUNK = 65536;

    /* ================================================================
     |  Run a backup
     * ================================================================ */

    public static function run(string $trigger = 'manual', bool $withFiles = true, ?int $userId = null): BackupRun
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $run = BackupRun::create([
            'started_at' => now(), 'status' => 'running', 'trigger' => $trigger, 'created_by' => $userId,
        ]);

        $tmpDir = self::tmpDir();
        $plain  = $tmpDir . '/db-' . now()->format('Y-m-d-His') . '.sql.gz';
        $final  = $plain;
        $notes  = [];

        try {
            self::dump($plain);

            [$ok, $why] = self::verifyGzip($plain);

            if (! $ok) {
                throw new RuntimeException("The database dump is not complete: {$why}");
            }

            $passphrase = (string) config('backup.passphrase');
            $encrypted  = false;

            if ($passphrase !== '') {
                $final = $plain . '.enc';
                self::encrypt($plain, $final, $passphrase);
                self::decrypt($final, null, $passphrase);   // proves it can be read back
                @unlink($plain);
                $encrypted = true;
            }

            $name = basename($final);
            $size = filesize($final);

            $status  = 'success';
            $offsite = 'none';
            $stats   = ['total' => 0, 'copied' => 0, 'bytes' => 0, 'failed' => 0];

            foreach (self::targets() as $label => $disk) {
                try {
                    $stream = fopen($final, 'rb');
                    $disk->writeStream("database/{$name}", $stream);

                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    if ((int) $disk->size("database/{$name}") !== (int) $size) {
                        throw new RuntimeException('The stored copy is a different size from the original.');
                    }

                    if ($withFiles) {
                        $mirror = self::mirror($disk, $label);

                        if ($label === 'local') {
                            $stats = $mirror;
                        }

                        if ($mirror['failed'] > 0) {
                            $status  = 'partial';
                            $notes[] = "{$label}: {$mirror['failed']} files could not be copied.";
                        }
                    }

                    self::prune($disk);

                    if ($label === 'offsite') {
                        $offsite = 'ok';
                    }
                } catch (Throwable $e) {
                    report($e);

                    if ($label === 'local') {
                        throw $e;   // the local copy is essential
                    }

                    $offsite = 'failed';
                    $status  = 'partial';
                    $notes[] = 'Offsite copy failed: ' . Str::limit($e->getMessage(), 200);
                }
            }

            $run->update([
                'status'       => $status,
                'finished_at'  => now(),
                'db_file'      => $name,
                'db_bytes'     => $size,
                'db_encrypted' => $encrypted,
                'files_total'  => $stats['total'],
                'files_copied' => $stats['copied'],
                'files_bytes'  => $stats['bytes'],
                'offsite'      => $offsite,
                'verified'     => true,
                'message'      => $notes ? implode(' ', $notes) : null,
            ]);

            if ($status === 'success') {
                self::ping();
            } else {
                self::alert('Backup finished with problems', implode("\n", $notes));
            }
        } catch (Throwable $e) {
            report($e);

            $run->update(['status' => 'failed', 'finished_at' => now(), 'message' => Str::limit($e->getMessage(), 1500, '')]);

            self::alert('The school system backup FAILED', "The nightly backup did not complete.\n\nReason: " . $e->getMessage()
                . "\n\nFix the problem and run a backup again from System, Backups. Until a backup succeeds, a failure of the server could lose data.");
        } finally {
            @unlink($plain);
            @unlink($plain . '.enc');
        }

        return $run->refresh();
    }

    /* ================================================================
     |  The database dump
     * ================================================================ */

    private static function dump(string $gzPath): void
    {
        $c = self::connection();
        $options = self::optionFile($c);

        $command = array_merge(
            [config('backup.mysqldump'), '--defaults-extra-file=' . $options],
            preg_split('/\s+/', trim((string) config('backup.dump_options'))) ?: [],
            [$c['database']]
        );

        $gz = gzopen($gzPath, 'wb6');

        if (! $gz) {
            @unlink($options);
            throw new RuntimeException('Cannot write the backup file. Check that the storage folder is writable.');
        }

        $errors  = '';
        $process = new Process($command);
        $process->setTimeout(null);

        try {
            $process->run(function ($type, $buffer) use ($gz, &$errors) {
                if ($type === Process::OUT) {
                    gzwrite($gz, $buffer);
                } else {
                    $errors .= $buffer;
                }
            });
        } finally {
            gzclose($gz);
            @unlink($options);
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException('mysqldump failed. ' . Str::limit(trim($errors !== '' ? $errors : $process->getErrorOutput()), 500, '')
                . ' Check MYSQLDUMP_PATH in .env.');
        }
    }

    /**
     * @return array{0: bool, 1: string}
     */
    public static function verifyGzip(string $path): array
    {
        $handle = @gzopen($path, 'rb');

        if (! $handle) {
            return [false, 'The file cannot be opened.'];
        }

        $tail  = '';
        $bytes = 0;

        while (! gzeof($handle)) {
            $chunk = @gzread($handle, 1048576);

            if ($chunk === false) {
                gzclose($handle);

                return [false, 'The compressed file is damaged.'];
            }

            $bytes += strlen($chunk);
            $tail   = substr($tail . $chunk, -2048);
        }

        gzclose($handle);

        if ($bytes === 0) {
            return [false, 'The dump is empty.'];
        }

        return str_contains($tail, '-- Dump completed')
            ? [true, number_format($bytes) . ' bytes']
            : [false, 'It ends early: the completion marker is missing. Do not add --skip-comments to the dump options.'];
    }

    /* ================================================================
     |  Encryption (libsodium, authenticated, streamed)
     * ================================================================ */

    public static function encrypt(string $source, string $target, string $passphrase): void
    {
        self::needSodium();

        $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $key  = self::key($passphrase, $salt);

        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);

        $in  = fopen($source, 'rb');
        $out = fopen($target, 'wb');

        fwrite($out, self::MAGIC . $salt . $header);

        do {
            $chunk = fread($in, self::CHUNK);
            $eof   = feof($in);
            $tag   = $eof
                ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL
                : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;

            fwrite($out, sodium_crypto_secretstream_xchacha20poly1305_push($state, (string) $chunk, '', $tag));
        } while (! $eof);

        fclose($in);
        fclose($out);
        sodium_memzero($key);
    }

    /**
     * Decrypt a backup. With no target it only checks that the file can be read.
     *
     * @return int bytes of decrypted data
     */
    public static function decrypt(string $source, ?string $target, string $passphrase): int
    {
        self::needSodium();

        $in = fopen($source, 'rb');

        if (fread($in, strlen(self::MAGIC)) !== self::MAGIC) {
            fclose($in);

            throw new RuntimeException('This file is not an encrypted school backup.');
        }

        $salt   = fread($in, SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $header = fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        $key    = self::key($passphrase, $salt);
        $state  = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
        $out    = $target ? fopen($target, 'wb') : null;
        $read   = self::CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
        $bytes  = 0;
        $tag    = null;

        do {
            $chunk  = fread($in, $read);
            $eof    = feof($in);
            $result = $chunk === '' || $chunk === false ? false : sodium_crypto_secretstream_xchacha20poly1305_pull($state, $chunk);

            if ($result === false) {
                fclose($in);
                $out && fclose($out);
                sodium_memzero($key);

                throw new RuntimeException('The passphrase is wrong, or the backup file is damaged.');
            }

            [$plain, $tag] = $result;
            $bytes        += strlen($plain);
            $out && fwrite($out, $plain);
        } while (! $eof && $tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);

        fclose($in);
        $out && fclose($out);
        sodium_memzero($key);

        if ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
            throw new RuntimeException('The backup file is cut short.');
        }

        return $bytes;
    }

    private static function key(string $passphrase, string $salt): string
    {
        return sodium_crypto_pwhash(
            SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES,
            $passphrase,
            $salt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
        );
    }

    private static function needSodium(): void
    {
        if (! function_exists('sodium_crypto_pwhash')) {
            throw new RuntimeException('The PHP sodium extension is needed for encrypted backups. Enable it, or remove BACKUP_PASSPHRASE.');
        }
    }

    /* ================================================================
     |  Where backups go
     * ================================================================ */

    /**
     * @return array<string, Filesystem> local first, then offsite if configured
     */
    public static function targets(): array
    {
        $targets = [
            'local' => Storage::build(['driver' => 'local', 'root' => (string) config('backup.path'), 'throw' => true]),
        ];

        if (filled(config('backup.offsite_disk'))) {
            $targets['offsite'] = Storage::disk((string) config('backup.offsite_disk'));
        }

        return $targets;
    }

    /**
     * Copy new and changed files. Nothing already copied is sent again, and nothing is ever deleted.
     *
     * @return array{total: int, copied: int, bytes: int, failed: int}
     */
    private static function mirror(Filesystem $disk, string $label): array
    {
        $stateFile = storage_path("app/backup-state/{$label}.json");

        if (! is_dir(dirname($stateFile))) {
            @mkdir(dirname($stateFile), 0775, true);
        }

        $manifest = is_file($stateFile) ? (json_decode((string) file_get_contents($stateFile), true) ?: []) : [];
        $skipRoot = realpath((string) config('backup.path')) ?: '';
        $exclude  = (array) config('backup.exclude', []);
        $stats    = ['total' => 0, 'copied' => 0, 'bytes' => 0, 'failed' => 0];
        $unsaved  = 0;

        foreach ((array) config('backup.files', []) as $root) {
            $rootReal = realpath($root);

            if (! $rootReal || ! is_dir($rootReal)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($rootReal, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $path = $file->getPathname();

                // Never copy the backup folder into itself
                if ($skipRoot !== '' && str_starts_with($path, $skipRoot)) {
                    continue;
                }

                $relative = ltrim(str_replace('\\', '/', substr($path, strlen($rootReal))), '/');

                if (in_array(explode('/', $relative)[0], $exclude, true)) {
                    continue;
                }

                $key = 'files/' . basename($rootReal) . '/' . $relative;
                $sig = $file->getSize() . '-' . $file->getMTime();

                $stats['total']++;

                if (($manifest[$key] ?? null) === $sig) {
                    continue;
                }

                try {
                    $stream = fopen($path, 'rb');
                    $disk->writeStream($key, $stream);

                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    $manifest[$key] = $sig;
                    $stats['copied']++;
                    $stats['bytes'] += $file->getSize();
                    $unsaved++;
                } catch (Throwable $e) {
                    $stats['failed']++;
                    report($e);
                }

                if ($unsaved >= 500) {
                    file_put_contents($stateFile, json_encode($manifest));
                    $unsaved = 0;
                }
            }
        }

        file_put_contents($stateFile, json_encode($manifest));

        return $stats;
    }

    /**
     * Keep the newest three, then daily, weekly and monthly dumps for the periods in config/backup.php.
     */
    private static function prune(Filesystem $disk): void
    {
        $dumps = collect($disk->files('database'))
            ->map(fn ($path) => preg_match('/db-(\d{4})-(\d{2})-(\d{2})-\d{6}/', basename($path), $m)
                ? ['path' => $path, 'at' => Carbon::create((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay()]
                : null)
            ->filter()
            ->sortByDesc('path')
            ->values();

        $daily   = (int) config('backup.keep_daily', 14);
        $weekly  = (int) config('backup.keep_weekly', 8) * 7;
        $monthly = (int) config('backup.keep_monthly', 12) * 31;

        foreach ($dumps as $i => $dump) {
            if ($i < 3) {
                continue;
            }

            $age = intdiv(today()->timestamp - $dump['at']->timestamp, 86400);

            $keep = $age <= $daily
                || ($dump['at']->dayOfWeek === 0 && $age <= $weekly)
                || ($dump['at']->day === 1 && $age <= $monthly);

            if (! $keep) {
                $disk->delete($dump['path']);
            }
        }
    }

    /* ================================================================
     |  Checking backups
     * ================================================================ */

    /**
     * Read the newest stored dump back and make sure it is complete.
     *
     * @return array{0: bool, 1: string}
     */
    public static function verifyLatest(): array
    {
        $disk   = self::targets()['local'];
        $latest = collect($disk->files('database'))->sort()->last();

        if (! $latest) {
            return [false, 'There is no backup to check yet.'];
        }

        $local = null;

        try {
            $local = self::fetchPlain($disk, $latest);
            [$ok, $why] = self::verifyGzip($local);

            return [$ok, $ok ? basename($latest) . ' is complete and readable (' . $why . ').' : basename($latest) . ': ' . $why];
        } catch (Throwable $e) {
            return [false, $e->getMessage()];
        } finally {
            $local && @unlink($local);
        }
    }

    /**
     * Restore the newest dump into a temporary database, compare it, and remove it again.
     */
    public static function restoreTest(): BackupRun
    {
        @set_time_limit(0);

        $run = BackupRun::create(['started_at' => now(), 'status' => 'running', 'trigger' => 'restore-test']);

        $c       = self::connection();
        $testDb  = $c['database'] . '_restore_test';
        $plain   = null;
        $options = null;
        $created = false;

        try {
            $disk   = self::targets()['local'];
            $latest = collect($disk->files('database'))->sort()->last();

            if (! $latest) {
                throw new RuntimeException('There is no backup to test yet.');
            }

            $plain = self::fetchPlain($disk, $latest);

            DB::statement("DROP DATABASE IF EXISTS `{$testDb}`");
            DB::statement("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $created = true;

            $options = self::optionFile($c);
            $input   = fopen('compress.zlib://' . $plain, 'rb');

            $process = new Process([config('backup.mysql'), '--defaults-extra-file=' . $options, '--default-character-set=utf8mb4', $testDb]);
            $process->setTimeout(null);
            $process->setInput($input);
            $process->run();

            if (is_resource($input)) {
                fclose($input);
            }

            if (! $process->isSuccessful()) {
                throw new RuntimeException('The restore failed: ' . Str::limit(trim($process->getErrorOutput()), 400, ''));
            }

            $tables = fn (string $schema) => (int) DB::selectOne('select count(*) as c from information_schema.tables where table_schema = ?', [$schema])->c;
            $restoredTables = $tables($testDb);

            if ($restoredTables === 0) {
                throw new RuntimeException('The restored database has no tables.');
            }

            $lines = ["{$restoredTables} tables restored (live database has {$tables($c['database'])})."];

            foreach (['users', 'students', 'payments', 'invoices', 'evidence_files', 'audit_logs'] as $table) {
                if (Schema::hasTable($table)) {
                    $restored = (int) DB::selectOne("select count(*) as c from `{$testDb}`.`{$table}`")->c;
                    $lines[]  = "{$table}: {$restored} restored, " . DB::table($table)->count() . ' live';
                }
            }

            $run->update([
                'status' => 'success', 'finished_at' => now(), 'db_file' => basename($latest), 'verified' => true,
                'message' => implode("\n", $lines),
            ]);
        } catch (Throwable $e) {
            report($e);

            $run->update(['status' => 'failed', 'finished_at' => now(), 'message' => Str::limit($e->getMessage(), 1500, '')]);
        } finally {
            if ($created) {
                try {
                    DB::statement("DROP DATABASE IF EXISTS `{$testDb}`");
                } catch (Throwable) {
                }
            }

            $plain && @unlink($plain);
            $options && @unlink($options);
        }

        return $run->refresh();
    }

    /* ================================================================
     |  Status for the Backups page
     * ================================================================ */

    public static function status(): array
    {
        $runs = BackupRun::where('trigger', '!=', 'restore-test')->orderByDesc('id');

        $last        = (clone $runs)->first();
        $lastSuccess = (clone $runs)->whereIn('status', ['success', 'partial'])->first();
        $running     = (clone $runs)->where('status', 'running')->where('started_at', '>=', now()->subHours(4))->first();
        $hours       = $lastSuccess?->finished_at ? (int) floor($lastSuccess->finished_at->diffInHours(now(), true)) : null;
        $path        = (string) config('backup.path');

        $dumps = collect();

        try {
            $local = self::targets()['local'];
            $dumps = collect($local->files('database'))->sortDesc()->take(10)->map(fn ($p) => [
                'name' => basename($p), 'size' => (int) $local->size($p), 'at' => Carbon::createFromTimestamp($local->lastModified($p)),
            ])->values();
        } catch (Throwable) {
        }

        $real = realpath($path) ?: '';

        return [
            'last'        => $last,
            'last_success' => $lastSuccess,
            'running'     => $running,
            'hours'       => $hours,
            'stale'       => $hours === null || $hours > (int) config('backup.stale_hours', 26),
            'dumps'       => $dumps,
            'history'     => BackupRun::where('trigger', '!=', 'restore-test')->orderByDesc('id')->limit(15)->get(),
            'restore'     => BackupRun::where('trigger', 'restore-test')->orderByDesc('id')->first(),
            'free'        => is_dir($path) ? @disk_free_space($path) : @disk_free_space(storage_path()),
            'total'       => is_dir($path) ? @disk_total_space($path) : @disk_total_space(storage_path()),
            'encrypted'   => filled(config('backup.passphrase')),
            'offsite'     => config('backup.offsite_disk') ?: null,
            'path'        => $path,
            'in_webroot'  => $real !== '' && str_starts_with($real, realpath(public_path()) ?: '#'),
            'mysqldump'   => self::toolWorks((string) config('backup.mysqldump')),
        ];
    }

    /**
     * Email the administrators if there has been no good backup for too long.
     */
    public static function checkFresh(): bool
    {
        $status = self::status();

        if ($status['stale'] && ! $status['running']) {
            self::alert(
                'No recent backup of the school system',
                $status['last_success']
                    ? 'The last good backup finished ' . $status['hours'] . ' hours ago. Check System, Backups, and that the scheduler is running.'
                    : 'No successful backup has ever been recorded. Set up backups under System, Backups.'
            );

            return false;
        }

        return true;
    }

    public static function alert(string $subject, string $body): void
    {
        $admins = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->whereNull('disabled_at')->get();

        foreach ($admins as $user) {
            if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                $message = NotificationMessage::create([
                    'type' => 'staff_notice', 'channel' => 'email', 'recipient' => $user->email, 'recipient_name' => $user->name,
                    'user_id' => $user->id, 'subject' => $subject, 'body' => $body, 'status' => 'queued', 'attempts' => 0,
                ]);

                Notifier::deliver($message);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /* ---------------------------------------------------------------- */

    private static function ping(): void
    {
        if (blank(config('backup.ping_url'))) {
            return;
        }

        try {
            Http::timeout(10)->get((string) config('backup.ping_url'));
        } catch (Throwable) {
        }
    }

    private static function tmpDir(): string
    {
        $dir = storage_path('app/backup-tmp');

        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    private static function connection(): array
    {
        $c = config('database.connections.' . config('database.default'));

        if (! in_array($c['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Backups support MySQL and MariaDB databases.');
        }

        return $c;
    }

    /**
     * A temporary file holding the database login, so the password never appears in a process list.
     */
    private static function optionFile(array $c): string
    {
        $file = tempnam(sys_get_temp_dir(), 'schdb');
        $quote = fn ($v) => '"' . addcslashes((string) $v, '"\\') . '"';

        file_put_contents($file, "[client]\nuser={$quote($c['username'])}\npassword={$quote($c['password'])}\nhost={$quote($c['host'])}\nport=" . (int) ($c['port'] ?? 3306) . "\n");
        @chmod($file, 0600);

        return $file;
    }

    /**
     * Bring a stored dump back to a local, unencrypted .gz file for checking or restoring.
     */
    private static function fetchPlain(Filesystem $disk, string $path): string
    {
        $local = self::tmpDir() . '/' . Str::uuid() . '.dl';
        $in    = $disk->readStream($path);
        $out   = fopen($local, 'wb');

        stream_copy_to_stream($in, $out);
        fclose($out);

        if (is_resource($in)) {
            fclose($in);
        }

        if (! str_ends_with($path, '.enc')) {
            return $local;
        }

        $passphrase = (string) config('backup.passphrase');

        if ($passphrase === '') {
            @unlink($local);

            throw new RuntimeException('This backup is encrypted, but BACKUP_PASSPHRASE is not set.');
        }

        $plain = $local . '.gz';

        try {
            self::decrypt($local, $plain, $passphrase);
        } finally {
            @unlink($local);
        }

        return $plain;
    }

    private static function toolWorks(string $binary): bool
    {
        try {
            $process = new Process([$binary, '--version']);
            $process->setTimeout(8);
            $process->run();

            return $process->isSuccessful();
        } catch (Throwable) {
            return false;
        }
    }
}