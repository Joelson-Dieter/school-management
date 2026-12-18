<?php

namespace App\Support;

use App\Support\Mpesa\Daraja;
use App\Support\Notify\NotifySettings;
use App\Support\Notify\SmsGateway;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

class Readiness
{
    /** Things only a person can confirm: group => key => [title, detail] */
    public const MANUAL = [
        'Before going live' => [
            'defaults'      => ['Starter accounts replaced', 'Every starter login (admin@school.test, head@school.test, bursar@school.test and any test logins) is deleted or replaced by a real person with a strong password.'],
            'role_tour'     => ['Each role tested', 'You signed in as an administrator, headteacher, bursar, teacher, parent and learner and confirmed each sees only what they should.'],
            'real_data'     => ['Real data loaded and checked', 'Classes, sections, learners, fee structures and teacher assignments are loaded and spot-checked against the school\'s own records.'],
            'mpesa_live'    => ['M-Pesa live settings tested', 'Production keys are set, the callback addresses are registered, and a real KES 10 payment appeared as a receipt.'],
            'sms_ready'     => ['SMS ready', 'The gateway has credit, the sender ID is approved, and a test SMS reached a real phone.'],
            'parents_told'  => ['Parents know how to sign in', 'Parents have been told how to log in, what the portal shows, and who to contact for help.'],
        ],
        'Server and security' => [
            'https'         => ['HTTPS works and renews itself', 'The certificate renews automatically, or a reminder is set well before it expires.'],
            'firewall'      => ['Firewall configured', 'Only web traffic (80 and 443) is open to the world. The database port is not reachable from outside. SSH is limited to known addresses.'],
            'ssh_keys'      => ['SSH uses keys only', 'Password and root logins over SSH are switched off.'],
            'updates'       => ['Updates have an owner', 'A named person applies operating system and PHP security updates, and runs composer audit before each release.'],
            'monitoring'    => ['Monitoring and alerts', 'Someone is alerted if the site goes down or the nightly backup does not report in.'],
            'log_rotation'  => ['Log rotation', 'Logs are rotated (LOG_CHANNEL=daily) so they cannot fill the disk.'],
            'secrets'       => ['Secrets kept safe', 'The .env file, the backup passphrase and the gateway keys are stored in a password manager, with at least two trusted people able to find them.'],
        ],
        'Backups' => [
            'restore_drill' => ['Restore drill done', 'You restored a backup on a different machine and confirmed learners, payments, report cards and evidence photos all open.'],
            'offsite'       => ['A copy is kept off the server', 'The newest backup is also stored somewhere else (another site or cloud), not only on the server.'],
            'passphrase'    => ['Backup passphrase stored', 'The backup passphrase is written down safely. Without it encrypted backups cannot be opened.'],
        ],
        'School calendar' => [
            'cal_terms'    => ['Term dates entered', 'All three terms are entered for the year, from the Ministry of Education calendar, under School Calendar, Set Up.'],
            'cal_holidays' => ['Public holidays added', 'The public holidays are added, with Idd and any election day added once gazetted.'],
            'cal_week'     => ['School week is right', 'If learners attend on Saturdays, SCHOOL_DAYS includes 6, or each such day is added as an Extra school day.'],
        ],
        'School transport' => [
            'transport_docs'   => ['Vehicle and driver documents', 'Every bus has a valid NTSA inspection, Road Service Licence, insurance and speed limiter certificate. Every driver and conductor has a valid licence, PSV badge, medical and good conduct certificate. Confirm the current requirements with NTSA.'],
            'transport_belts'  => ['Seat belts and seat count', 'Every learner has a seat with a working seat belt, and the seat count recorded in the system is true.'],
            'transport_attendant' => ['A second adult on the bus', 'There is a conductor or matron on each bus, and the school has agreed its rule for checking the bus is empty at the end of each trip.'],
            'transport_consent' => ['Families informed', 'Families have been told how the bus works, who may collect a child, and what messages they will receive.'],
        ],
        'Board portal' => [
            'board_members'  => ['Board members checked', 'Every person with board access is on the current board list, with the correct term of office. Anyone who has left has been ended.'],
            'board_conf'     => ['Confidentiality agreed', 'Board members have agreed that documents in the portal are confidential and are not to be shared or forwarded.'],
            'board_release'  => ['Release rules', 'The school has agreed who decides what is published to the board, and that only approved statements and reviewed reports are released.'],
            'board_mail'     => ['Invitations work', 'A test invitation email reaches a board member, and the password reset link works.'],
        ],
        'Report cards' => [
            'freeze_on'     => ['Report card freeze is on', 'REPORT_FREEZE is true in the live .env, and published terms show as frozen under Report Freeze.'],
            'freeze_policy' => ['Correction policy', 'The school has agreed who may ask for a correction to a published report card, who approves it, and how families are told.'],
        ],
        'Assets and maintenance' => [
            'asset_register' => ['Asset register completed', 'Furniture, computers and equipment are registered with locations, and labels are on the items.'],
            'asset_verify'   => ['Rooms verified', 'Every room has been checked against the register in the last 12 months.'],
            'asset_policy'   => ['Disposal and write-off policy', 'The school has a rule for who may approve selling, scrapping or writing off assets.'],
            'asset_insure'   => ['Insurance reviewed', 'Insurance cover for buildings, vehicles and equipment has been reviewed against the register values. The system does not track insurance.'],
        ],
        'Donors and sponsorship' => [
            'donor_consent'   => ['Donor contact consent', 'Donors have agreed to receive news and appeals. Only contact those marked as agreed.'],
            'sponsor_consent' => ['Sponsorship consent forms', 'A signed consent form is kept for every sponsored learner, saying what the sponsor may see (name, class, progress, photos).'],
            'sponsor_terms'   => ['Sponsor agreements', 'Each programme has a written agreement with the sponsor covering amounts, reporting and how a learner\'s information is used.'],
            'donor_receipts'  => ['Receipts and acknowledgements', 'Every gift is receipted and acknowledged. Confirm with your accountant or KRA whether any gift needs a different receipt for tax purposes.'],
        ],
        'Child welfare and safeguarding' => [
            'dsl'          => ['Designated safeguarding lead appointed', 'A designated safeguarding lead and a deputy are chosen under Welfare Team, and every member of staff knows who they are.'],
            'cp_policy'    => ['Child protection policy written', 'The school has a written child protection and safeguarding policy that says who reports, to whom, and how quickly. Confirm the reporting duty with the Directorate of Children\'s Services or a lawyer.'],
            'welfare_training' => ['Staff trained', 'All staff know how to raise a concern, what to do if a child tells them something, and that they must never investigate or promise secrecy.'],
            'helpline'     => ['Helplines displayed', 'The child helpline (116) is displayed where learners can see it, and confirmed to still be current.'],
            'case_access'  => ['Case access reviewed', 'You have checked who has the headteacher, counsellor and administrator roles, and that nobody who should not see welfare cases can.'],
        ],
        'Data protection (Kenya)' => [
            'odpc'          => ['ODPC registration confirmed', 'You have confirmed with the Office of the Data Protection Commissioner whether the school must register as a data controller, and registered if so.'],
            'privacy'       => ['Privacy notice for parents', 'Parents are told what is collected, why, who sees it, how long it is kept, and their rights.'],
            'consent'       => ['Consent recorded where needed', 'Parental consent for children\'s data and photos is on file, and recorded under Photo Consent.'],
            'breach'        => ['Breach plan written', 'Someone is named to decide what counts as a breach and to notify the ODPC (the Act sets 72 hours) and the families affected. Confirm the current rules with the ODPC.'],
            'retention'     => ['Retention periods decided', 'You have decided how long to keep former learners\' records, evidence photos, fee records and audit logs.'],
            'dpia'          => ['Impact assessment considered', 'A data protection impact assessment has been done or deliberately ruled out (see the ODPC guidance note for the education sector).'],
            'staff_rules'   => ['Staff briefed', 'Staff know not to share logins, not to photograph learners on personal phones, and how to report a lost device or a wrong message.'],
            'processors'    => ['Service providers covered', 'Agreements exist with the host, SMS gateway and backup provider, and you know where each stores data.'],
        ],
    ];

    /* ================================================================
     |  Automatic checks
     * ================================================================ */

    /**
     * @return array<string, array<int, array{level: string, title: string, detail: string}>>
     */
    public static function checks(): array
    {
        $prod = app()->isProduction();
        $out  = [];
        $add  = function (string $group, string $level, string $title, string $detail) use (&$out) {
            $out[$group][] = compact('level', 'title', 'detail');
        };
        $must = $prod ? 'fail' : 'warn';

        /* ---- Application ---- */
        $g = 'Application';
        $add($g, $prod ? 'ok' : 'warn', 'Environment: ' . config('app.env'), $prod ? 'Running in production mode.' : 'Set APP_ENV=production on the live server.');
        $add($g, config('app.debug') ? $must : 'ok', config('app.debug') ? 'Debug mode is ON' : 'Debug mode is off', config('app.debug') ? 'Debug pages show passwords and settings to anyone who triggers an error. Set APP_DEBUG=false.' : 'Errors show a plain page.');
        $add($g, filled(config('app.key')) ? 'ok' : 'fail', filled(config('app.key')) ? 'Application key is set' : 'Application key is missing', 'Run php artisan key:generate on first install. Never change it later on a live system.');

        $url = (string) config('app.url');
        $add($g, str_starts_with($url, 'https://') ? 'ok' : $must, str_starts_with($url, 'https://') ? 'APP_URL uses HTTPS' : 'APP_URL does not use HTTPS', "Currently {$url}. Passwords and children's data must travel encrypted.");
        $add($g, preg_match('/(\.test|\.local|localhost|127\.0\.0\.1)/', $url) ? $must : 'ok', 'APP_URL is a public address', preg_match('/(\.test|\.local|localhost|127\.0\.0\.1)/', $url) ? "{$url} is a local address. M-Pesa and SMS callbacks cannot reach it." : $url);
        $add($g, config('app.timezone') === 'Africa/Nairobi' ? 'ok' : 'warn', 'Time zone: ' . config('app.timezone'), 'Set APP_TIMEZONE=Africa/Nairobi so terms, reminders and quiet hours use Kenyan time.');
        $add($g, app()->configurationIsCached() ? 'ok' : ($prod ? 'warn' : 'info'), app()->configurationIsCached() ? 'Configuration is cached' : 'Configuration is not cached', 'Run php artisan optimize after each deployment.');

        $logging = config('logging.default');
        $add($g, in_array($logging, ['daily', 'syslog', 'errorlog', 'stderr'], true) ? 'ok' : 'warn', 'Log channel: ' . $logging, 'The "single" log file grows without limit. Use LOG_CHANNEL=daily and LOG_DAILY_DAYS=14.');

        /* ---- Sessions and cookies ---- */
        $g = 'Sessions and cookies';
        $secure = config('session.secure');
        $add($g, $secure ? 'ok' : (str_starts_with($url, 'https://') ? 'warn' : 'info'), $secure ? 'Session cookies are HTTPS-only' : 'Session cookies are not marked secure', 'Set SESSION_SECURE_COOKIE=true once the site runs on HTTPS.');
        $add($g, config('session.http_only') ? 'ok' : 'fail', 'Session cookies hidden from scripts', 'session.http_only should be true.');
        $add($g, in_array(config('session.same_site'), ['lax', 'strict'], true) ? 'ok' : 'warn', 'SameSite: ' . (config('session.same_site') ?: 'none'), 'Use lax or strict.');
        $add($g, request()->isSecure() ? 'ok' : $must, request()->isSecure() ? 'This page was loaded over HTTPS' : 'This page was NOT loaded over HTTPS', 'If you are behind a proxy or load balancer, make sure it forwards the original scheme.');

        /* ---- Server ---- */
        $g = 'Server and PHP';
        $add($g, version_compare(PHP_VERSION, '8.3.0', '>=') ? 'ok' : 'warn', 'PHP ' . PHP_VERSION, 'PHP 8.3 or newer is expected.');

        foreach (['pdo_mysql' => 'database', 'mbstring' => 'text handling', 'openssl' => 'encryption', 'gd' => 'photo resizing', 'zip' => 'file archives', 'sodium' => 'encrypted backups', 'exif' => 'photo orientation', 'fileinfo' => 'upload checks', 'zlib' => 'compressed backups', 'curl' => 'payment and SMS calls'] as $ext => $why) {
            $add($g, extension_loaded($ext) ? 'ok' : (in_array($ext, ['exif', 'sodium', 'zip'], true) ? 'warn' : 'fail'), "PHP extension {$ext}", extension_loaded($ext) ? "Loaded ({$why})." : "Missing. It is needed for {$why}.");
        }

        $bytes = fn (string $ini) => (int) ini_parse_quantity((string) ini_get($ini));
        $upload = $bytes('upload_max_filesize');
        $post   = $bytes('post_max_size');
        $mem    = ini_get('memory_limit') === '-1' ? PHP_INT_MAX : $bytes('memory_limit');

        $add($g, $upload >= 6 * 1048576 ? 'ok' : 'warn', 'Upload limit: ' . ini_get('upload_max_filesize'), 'Evidence photos can be 5 MB each. Use at least 8M.');
        $add($g, $post >= 32 * 1048576 ? 'ok' : 'warn', 'Post limit: ' . ini_get('post_max_size'), 'An evidence item can hold 6 files of 5 MB. Use at least 40M, and the same in the web server.');
        $add($g, $mem >= 256 * 1048576 ? 'ok' : 'warn', 'Memory limit: ' . ini_get('memory_limit'), 'Report cards for a whole class and photo resizing need at least 256M.');
        $add($g, is_writable(storage_path('app')) && is_writable(storage_path('logs')) ? 'ok' : 'fail', 'Storage folders are writable', 'storage/app and storage/logs must be writable by the web server user.');

        foreach ([storage_path() => 'application storage'] as $path => $label) {
            $free = @disk_free_space($path);
            $total = @disk_total_space($path);

            if ($free !== false && $total) {
                $pct = round($free / $total * 100);
                $add($g, ($free < 2 * 1073741824 || $pct < 10) ? 'warn' : 'ok', 'Disk space on ' . $label . ': ' . number_format($free / 1073741824, 1) . ' GB free (' . $pct . '%)', 'Evidence photos and backups grow over time. Keep at least 10% free.');
            }
        }

        /* ---- Database ---- */
        $g = 'Database';
        $c = config('database.connections.' . config('database.default'));
        $add($g, ($c['username'] ?? '') === 'root' ? $must : 'ok', 'Database user: ' . ($c['username'] ?? '?'), 'Use a dedicated user with rights only on the school database, not root.');
        $add($g, blank($c['password'] ?? '') ? $must : 'ok', blank($c['password'] ?? '') ? 'The database has no password' : 'The database has a password', 'Set a long random database password.');

        /* ---- Scheduler and backups ---- */
        $g = 'Scheduler and backups';
        $add($g, NotifySettings::schedulerAlive() ? 'ok' : 'fail', NotifySettings::schedulerAlive() ? 'The scheduler is running' : 'The scheduler is not running', 'Backups, reminders and held messages all depend on it. Add the cron line from the deployment guide.');

        $b = Backup::status();
        $add($g, $b['last_success'] ? ($b['stale'] ? 'fail' : 'ok') : 'fail', $b['last_success'] ? 'Last good backup ' . $b['hours'] . ' hours ago' : 'No backup has ever succeeded', 'Open System, Backups, run a backup and fix any error.');
        $add($g, $b['offsite'] ? 'ok' : 'warn', $b['offsite'] ? 'Offsite copy is configured (' . $b['offsite'] . ')' : 'No offsite copy', 'A copy only on this server is lost if the server is lost. Set BACKUP_OFFSITE_DISK.');
        $add($g, $b['encrypted'] ? 'ok' : 'warn', $b['encrypted'] ? 'Backups are encrypted' : 'Backups are not encrypted', 'They contain children\'s and parents\' personal data. Set BACKUP_PASSPHRASE.');
        $add($g, $b['in_webroot'] ? 'fail' : 'ok', $b['in_webroot'] ? 'The backup folder is inside the website' : 'The backup folder is outside the website', 'Anyone could download backups kept inside the public folder.');
        $add($g, $b['mysqldump'] ? 'ok' : 'fail', $b['mysqldump'] ? 'mysqldump was found' : 'mysqldump was not found', 'Set MYSQLDUMP_PATH in .env to the full path of mysqldump.');

        $restore = $b['restore'];
        $add($g, ($restore && $restore->status === 'success' && $restore->finished_at && $restore->finished_at->gt(now()->subDays(90))) ? 'ok' : 'warn',
            $restore ? 'Last restore test: ' . $restore->status . ' on ' . $restore->started_at->format('d M Y') : 'No restore test yet',
            'Run php artisan school:backup-restore-test at least every three months.');

        /* ---- Messaging and payments ---- */
        $g = 'Messaging and payments';
        $add($g, SmsGateway::driver() === 'log' ? $must : 'ok', 'SMS: ' . (SmsGateway::driver() === 'log' ? 'test mode, nothing is really sent' : SmsGateway::driver()), 'Set SMS_DRIVER=africastalking with live keys.');
        $add($g, in_array(config('mail.default'), ['log', 'array'], true) ? $must : 'ok', 'Email: ' . config('mail.default'), 'Set MAIL_MAILER=smtp (or another real mailer).');

        if (config('mpesa.enabled')) {
            $add($g, config('mpesa.env') === 'production' ? 'ok' : $must, 'M-Pesa: ' . config('mpesa.env'), 'Set MPESA_ENV=production with production keys when the school goes live.');
            $add($g, Daraja::checks()['ready'] ? 'ok' : 'fail', Daraja::checks()['ready'] ? 'M-Pesa callback setup is complete' : 'M-Pesa callback setup is incomplete', 'Open Fees, M-Pesa Setup and work through the checklist.');
        } else {
            $add($g, 'info', 'M-Pesa payments are switched off', 'Set MPESA_ENABLED=true when you are ready.');
        }

        /* ---- Audit ---- */
        $g = 'Audit log';
        $recent = DB::table('audit_logs')->where('created_at', '>=', now()->subDays(7))->count();
        $add($g, config('audit.enabled') ? ($recent > 0 ? 'ok' : 'warn') : 'fail', config('audit.enabled') ? "{$recent} entries in the last 7 days" : 'The audit log is switched off', 'Set AUDIT_ENABLED=true. Entries should appear whenever anyone changes a record.');
        $add($g, Route::has('register') ? $must : 'ok', Route::has('register') ? 'Public registration is open' : 'Public registration is closed', 'Remove the register routes from routes/auth.php.');

        return $out;
    }

    /**
     * Ask the website from the outside whether secret files can be downloaded.
     *
     * @return array<int, array{level: string, title: string, detail: string}>
     */
    public static function online(): array
    {
        $results = [];

        foreach (['/.env' => 'The .env file', '/storage/logs/laravel.log' => 'The error log'] as $path => $label) {
            $target = url($path);

            try {
                $status = Http::timeout(5)->withoutRedirecting()->get($target)->status();
                $bad    = $status === 200;

                $results[] = [
                    'level'  => $bad ? 'fail' : 'ok',
                    'title'  => $label . ($bad ? ' CAN be downloaded' : ' is not downloadable'),
                    'detail' => "Asked for {$target}: answer {$status}." . ($bad ? ' Fix the web server configuration at once: it must refuse dotfiles and the storage folder.' : ''),
                ];
            } catch (\Throwable) {
                $results[] = ['level' => 'info', 'title' => $label . ': could not check', 'detail' => "This server could not reach {$target}. Test it yourself from a phone's browser."];
            }
        }

        return $results;
    }

    /**
     * Manual items with who ticked them and when.
     */
    public static function manual(): Collection
    {
        $state = DB::table('readiness_items')->get()->keyBy('item');
        $users = DB::table('users')->whereIn('id', $state->pluck('done_by')->filter())->pluck('name', 'id');

        return collect(self::MANUAL)->map(fn ($items) => collect($items)->map(function ($item, $key) use ($state, $users) {
            $row = $state->get($key);

            return [
                'key'    => $key,
                'title'  => $item[0],
                'detail' => $item[1],
                'done'   => (bool) $row,
                'at'     => $row ? \Carbon\Carbon::parse($row->done_at) : null,
                'by'     => $row ? ($users[$row->done_by] ?? null) : null,
                'note'   => $row->note ?? null,
            ];
        })->values());
    }

    public static function manualKeys(): array
    {
        return collect(self::MANUAL)->flatMap(fn ($items) => array_keys($items))->all();
    }
}