<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Check Timeout
    |--------------------------------------------------------------------------
    |
    | Read by the checks behind `GET /system/health` and the alert rules that
    | watch them. Each check's time budget, in seconds; a check that overruns
    | is reported as down.
    |
    */

    'check_timeout' => (int) env('HEALTH_CHECK_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Scheduler
    |--------------------------------------------------------------------------
    |
    | `system:heartbeat` runs every minute, so a heartbeat older than
    | `heartbeat_stale_seconds` means the scheduler is dead. A command is
    | overdue once it has not started for `overdue_factor` times its expected
    | interval.
    |
    */

    'scheduler' => [
        'heartbeat_stale_seconds' => (int) env('HEALTH_SCHEDULER_STALE_SECONDS', 180),
        'overdue_factor' => (float) env('HEALTH_SCHEDULER_OVERDUE_FACTOR', 2.5),
        'overdue_grace_seconds' => 120,
        'keep_runs_days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queues
    |--------------------------------------------------------------------------
    |
    | How long the oldest waiting job may wait before a queue is degraded and
    | then down, and how many failed jobs make it so. `overrides` sets limits
    | per queue, such as 'ai-agent' => ['warning' => 60, 'critical' => 180].
    |
    */

    'queues' => [
        'wait_warning_seconds' => (int) env('HEALTH_QUEUE_WAIT_WARNING', 300),
        'wait_critical_seconds' => (int) env('HEALTH_QUEUE_WAIT_CRITICAL', 900),
        'overrides' => [],
        'failed_jobs_warning' => (int) env('HEALTH_FAILED_JOBS_WARNING', 25),
        'failed_jobs_critical' => (int) env('HEALTH_FAILED_JOBS_CRITICAL', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Disk
    |--------------------------------------------------------------------------
    |
    | Free space left on the storage disk before it is degraded and then down.
    |
    */

    'disk' => [
        'path' => storage_path(),
        'free_percent_warning' => 15,
        'free_percent_critical' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Stuck Work
    |--------------------------------------------------------------------------
    |
    | Runs and trigger events left unfinished for longer than this count as
    | stuck.
    |
    */

    'stuck' => [
        'runs_after_minutes' => (int) env('HEALTH_STUCK_RUNS_MINUTES', 60),
        'trigger_events_after_minutes' => (int) env('HEALTH_STUCK_EVENTS_MINUTES', 15),
        'warning_count' => 1,
        'critical_count' => 25,
    ],

    /*
    |--------------------------------------------------------------------------
    | Snapshots
    |--------------------------------------------------------------------------
    |
    | How long saved health snapshots are kept.
    |
    */

    'snapshots' => [
        'keep_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Bulk Retry Limit
    |--------------------------------------------------------------------------
    |
    | Bulk failed-job actions never touch more than this many jobs in one
    | call.
    |
    */

    'bulk_retry_limit' => 500,

    /*
    |--------------------------------------------------------------------------
    | Redacted Payload Keys
    |--------------------------------------------------------------------------
    |
    | Payload keys whose values are replaced before a failed job is shown.
    |
    */

    'redact_keys' => ['password', 'secret', 'token', 'authorization', 'api_key', 'apikey', 'key', 'credential', 'cookie', 'signature'],

];
