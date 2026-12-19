<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backups
    |--------------------------------------------------------------------------
    |
    | This option switches the Super Admin backup tools on. The backup engine
    | itself is configured in `config/backup.php` (spatie/laravel-backup).
    |
    */

    'enabled' => (bool) env('BACKUPS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Disk
    |--------------------------------------------------------------------------
    |
    | The filesystem disk backups are written to and downloaded from.
    |
    */

    'disk' => env('BACKUP_DISK', 'backups'),

    /*
    |--------------------------------------------------------------------------
    | Schedule
    |--------------------------------------------------------------------------
    |
    | Scheduled runs (server time). `nightly_at` is the nightly full dump;
    | `hourly` is an optional extra, off by default, to shorten the worst-case
    | data loss. `monitor_at` is when the backups are checked.
    |
    */

    'schedule' => [
        'nightly_at' => env('BACKUP_NIGHTLY_AT', '02:30'),
        'hourly' => (bool) env('BACKUP_HOURLY', false),
        'monitor_at' => env('BACKUP_MONITOR_AT', '03:30'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Download Links
    |--------------------------------------------------------------------------
    |
    | How long a download link works. The link comes from the bucket itself (a
    | pre-signed URL), so it needs no server in the middle.
    |
    */

    'download_url_ttl_minutes' => (int) env('BACKUP_DOWNLOAD_TTL_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Stale Runs
    |--------------------------------------------------------------------------
    |
    | A run still `running` after this long is treated as dead (the worker was
    | killed) and marked failed by the next run's housekeeping.
    |
    */

    'stale_after_minutes' => (int) env('BACKUP_STALE_AFTER_MINUTES', 120),

];
