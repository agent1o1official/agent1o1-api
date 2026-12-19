<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Morning Digest
    |--------------------------------------------------------------------------
    |
    | The recurring tasks shown in the admin panel are checked automatically.
    | The morning reminder goes out at this time (HH:MM, UTC) through the
    | admin alert channels in config/admin_alerts.php, and only when something
    | needs attention.
    |
    */

    'digest_at' => env('OPERATIONS_DIGEST_AT', '08:00'),

    /*
    |--------------------------------------------------------------------------
    | Snooze Lengths
    |--------------------------------------------------------------------------
    |
    | The snooze lengths on offer, in hours.
    |
    */

    'snooze_hours' => [24, 72, 168],

    /*
    |--------------------------------------------------------------------------
    | Task Targets
    |--------------------------------------------------------------------------
    |
    | The admin pages a task can point to. The panel turns each into a link.
    |
    */

    'targets' => [
        'dashboard', 'runs', 'system', 'maintenance', 'backups', 'alerts', 'billing-events', 'audit',
        'admin-team', 'revenue', 'unit-economics', 'recommendations', 'referrals', 'catalog',
        'broadcasts', 'ai-models', 'pricing',
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic Checks
    |--------------------------------------------------------------------------
    |
    | The limits the automatic checks use to decide between "all clear", "look
    | at this" and "act now".
    |
    */

    'checks' => [
        'scheduler_warn_seconds' => 180,
        'scheduler_fail_seconds' => 600,
        'health_max_age_minutes' => 15,
        'failed_jobs_fail_at' => 25,
        'stuck_work_fail_at' => 10,
        'webhook_fail_after_hours' => 24,
        'backups_max_age_hours' => 26,
    ],

];
