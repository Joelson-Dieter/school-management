<?php

return [

    // Where backups are kept on this server. Use a different drive or a mounted volume,
    // never a folder inside the website.
    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),

    // Optional second copy: the name of a disk in config/filesystems.php (for example s3 or sftp)
    'offsite_disk' => env('BACKUP_OFFSITE_DISK'),

    // Encrypts the database dump. Keep it somewhere safe: without it the dump cannot be opened.
    'passphrase' => env('BACKUP_PASSPHRASE'),

    // Full paths on Windows, for example C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe
    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'mysql'     => env('MYSQL_PATH', 'mysql'),

    // Add --no-tablespaces if mysqldump complains about the PROCESS privilege
    'dump_options' => env('BACKUP_DUMP_OPTIONS', '--single-transaction --quick --routines --triggers --events --default-character-set=utf8mb4'),

    // Folders whose files are copied (evidence photos live in storage/app/private/evidence)
    'files' => [
        storage_path('app/private'),
        storage_path('app/public'),
    ],

    // Folders directly inside those that are NOT copied (temporary uploads, login detail files)
    'exclude' => ['learner-imports', 'curriculum-imports'],

    'keep_daily'   => 14,
    'keep_weekly'  => 8,
    'keep_monthly' => 12,

    // Warn when the newest good backup is older than this
    'stale_hours' => 26,

    // Optional address pinged after every good backup, for an outside monitoring service
    'ping_url' => env('BACKUP_PING_URL'),
];