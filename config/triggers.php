<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trigger Nodes
    |--------------------------------------------------------------------------
    |
    | Triggers start runs automatically: schedules, webhooks, polling and "Run
    | now". Plan caps live in each plan's `limits`, and the assistant's own
    | triggers in config/assistant.php. Turning this off hides the trigger
    | nodes from the editor; triggers already published keep running.
    |
    */

    'nodes_enabled' => (bool) env('TRIGGERS_NODES_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Circuit Breaker
    |--------------------------------------------------------------------------
    |
    | A trigger switches itself off, and its owners are notified, after this
    | many failed events in a row (`Trigger::recordFailure()`). One run that
    | starts resets the streak, and so does switching it back on.
    |
    */

    'failures_before_disable' => (int) env('TRIGGERS_FAILURES_BEFORE_DISABLE', 3),

    /*
    |--------------------------------------------------------------------------
    | Failure Limit Range
    |--------------------------------------------------------------------------
    |
    | A trigger can set its own failure limit (`config.max_failures`, the
    | "Switch off after failures in a row" setting) within this range.
    |
    */

    'max_failures_range' => [1, 20],

    /*
    |--------------------------------------------------------------------------
    | Skipped Events
    |--------------------------------------------------------------------------
    |
    | Events dropped without running (out of credits, or the last run still
    | going under the "skip" overlap policy) switch a trigger off after this
    | many in a row: it fires far more often than the workspace can run it.
    |
    */

    'skips_before_disable' => (int) env('TRIGGERS_SKIPS_BEFORE_DISABLE', 25),

    /*
    |--------------------------------------------------------------------------
    | Storm Detector
    |--------------------------------------------------------------------------
    |
    | A trigger that takes in more than `max_events_per_minute` events in one
    | minute is switched off and its owners told, so a loop upstream can't
    | spend the workspace's credits. A trigger can set its own `storm_limit`.
    | Triggers that group events or wait for quiet are exempt, and "Run now"
    | is never counted.
    |
    */

    'storm' => [
        'enabled' => (bool) env('TRIGGERS_STORM_ENABLED', true),
        'max_events_per_minute' => (int) env('TRIGGERS_STORM_MAX_EVENTS_PER_MINUTE', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Waiting for Quiet
    |--------------------------------------------------------------------------
    |
    | A trigger with `config.debounce_seconds` holds its events and runs once
    | when none has arrived for that long. The oldest held event forces a run
    | after `max_wait_seconds`. Checked every minute by
    | `triggers:flush-batches`, so a wait is accurate to about a minute.
    |
    */

    'debounce' => [
        'max_wait_seconds' => (int) env('TRIGGERS_DEBOUNCE_MAX_WAIT_SECONDS', 3600),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Rate Limit
    |--------------------------------------------------------------------------
    |
    | `POST /api/hooks/{token}` is authenticated by its token alone, so each
    | token may be called this many times per minute (the `trigger-hooks`
    | limiter, shared with Wait callbacks). Excess requests get a 429.
    |
    */

    'hook_rate_limit_per_minute' => (int) env('TRIGGERS_HOOK_RATE_LIMIT_PER_MINUTE', 120),

    /*
    |--------------------------------------------------------------------------
    | Webhook Body Size
    |--------------------------------------------------------------------------
    |
    | Webhook bodies larger than this many kilobytes get a 413 before anything
    | is parsed or stored.
    |
    */

    'max_webhook_body_kb' => (int) env('TRIGGERS_MAX_WEBHOOK_BODY_KB', 1024),

    /*
    |--------------------------------------------------------------------------
    | Payload Snippet
    |--------------------------------------------------------------------------
    |
    | How much of a webhook's raw body an event keeps for display, alongside
    | the parsed payload.
    |
    */

    'payload_snippet_chars' => (int) env('TRIGGERS_PAYLOAD_SNIPPET_CHARS', 5000),

    /*
    |--------------------------------------------------------------------------
    | Stored Headers
    |--------------------------------------------------------------------------
    |
    | The only webhook request headers ever stored on an event.
    |
    */

    'allowed_headers' => [
        'X-Notion-Signature',
        'X-GitHub-Delivery',
        'X-GitHub-Event',
        'X-Hub-Signature-256',
        'Stripe-Signature',
        'X-Slack-Signature',
        'X-Slack-Request-Timestamp',
        'Content-Type',
        'User-Agent',
    ],

    /*
    |--------------------------------------------------------------------------
    | Synchronous Webhook Responses
    |--------------------------------------------------------------------------
    |
    | The longest a webhook set to "Respond with the result" holds the request
    | open waiting for its run to finish. The wait ties up a web worker, so
    | keep it well under the proxy's request timeout.
    |
    */

    'max_sync_wait_seconds' => (int) env('TRIGGERS_MAX_SYNC_WAIT_SECONDS', 25),

    /*
    |--------------------------------------------------------------------------
    | Schedules
    |--------------------------------------------------------------------------
    |
    | `triggers:run-due` (every minute) fires each schedule whose
    | `next_run_at` has arrived. A slot missed while the scheduler was down
    | still fires once if it's no older than this many minutes; older slots
    | are skipped.
    |
    */

    'schedule_catch_up_minutes' => (int) env('TRIGGERS_SCHEDULE_CATCH_UP_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Polling Interval
    |--------------------------------------------------------------------------
    |
    | The interval for a plain polling trigger that doesn't set one. App
    | readers bring their own default (1 minute for inboxes, chat and Sheets,
    | 5 for the rest).
    |
    */

    'poll_every_minutes' => (int) env('TRIGGERS_POLL_EVERY_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Minimum Polling Interval
    |--------------------------------------------------------------------------
    |
    | No trigger polls more often than this many minutes.
    |
    */

    'min_poll_interval_minutes' => (int) env('TRIGGERS_MIN_POLL_INTERVAL_MINUTES', 1),

    /*
    |--------------------------------------------------------------------------
    | Items per Poll
    |--------------------------------------------------------------------------
    |
    | How many items one poll looks at. The rest wait for the next poll, so
    | one huge response can't start thousands of runs at once.
    |
    */

    'poll_max_items' => (int) env('TRIGGERS_POLL_MAX_ITEMS', 100),

    /*
    |--------------------------------------------------------------------------
    | Poll Lock
    |--------------------------------------------------------------------------
    |
    | How long a poll holds its trigger's lock if the worker dies mid-poll,
    | before another poll may start.
    |
    */

    'poll_lock_seconds' => (int) env('TRIGGERS_POLL_LOCK_SECONDS', 600),

    /*
    |--------------------------------------------------------------------------
    | Deleted-Item Triggers
    |--------------------------------------------------------------------------
    |
    | "Deleted" triggers (a row removed, an item deleted) have no feed to
    | read: they keep the ids that were there and report the ones that went
    | missing (PresenceTracker). `max_tracked` is how many ids one trigger may
    | keep; a longer list is refused with a message to narrow it, rather than
    | watched halfway.
    |
    */

    'removal' => [
        'max_tracked' => (int) env('TRIGGERS_REMOVAL_MAX_TRACKED', 2000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Push Reconciliation
    |--------------------------------------------------------------------------
    |
    | A trigger whose push subscription is working only polls this often, to
    | catch anything push missed. Without push it polls at its own interval.
    |
    */

    'push_reconcile_poll_minutes' => (int) env('TRIGGERS_PUSH_RECONCILE_POLL_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Adaptive Polling
    |--------------------------------------------------------------------------
    |
    | Polling that backs off. A trigger without working push that finds
    | nothing new waits one more interval for every `after_empty_polls` empty
    | polls in a row, up to `max_multiplier` intervals; anything new starts it
    | over. Most polls of a quiet trigger find nothing, so this is where
    | polling cost goes. Off, every trigger polls at its own interval.
    |
    */

    'adaptive_poll' => [
        'enabled' => (bool) env('TRIGGERS_ADAPTIVE_POLL', true),
        'after_empty_polls' => (int) env('TRIGGERS_ADAPTIVE_POLL_AFTER', 6),
        'max_multiplier' => (int) env('TRIGGERS_ADAPTIVE_POLL_MAX', 4),
    ],

    /*
    |--------------------------------------------------------------------------
    | Transient Poll Failures
    |--------------------------------------------------------------------------
    |
    | A poll that fails with a temporary error (a rate limit, a 5xx, a dropped
    | connection) only counts toward the circuit breaker after this many in a
    | row. Any other error counts at once.
    |
    */

    'poll_transient_failures_before_count' => (int) env('TRIGGERS_POLL_TRANSIENT_FAILURES_BEFORE_COUNT', 30),

    /*
    |--------------------------------------------------------------------------
    | Fire Queue
    |--------------------------------------------------------------------------
    |
    | The queue `FireTriggerEvent` runs on. Polls and firings run on separate
    | queues, so a burst of polling can't delay a webhook-fired event. Each
    | queue needs a Horizon supervisor (config/horizon.php).
    |
    */

    'fire_queue' => env('TRIGGERS_FIRE_QUEUE', 'triggers-event'),

    /*
    |--------------------------------------------------------------------------
    | Poll Queue
    |--------------------------------------------------------------------------
    |
    | The queue `PollTrigger` runs on.
    |
    */

    'poll_queue' => env('TRIGGERS_POLL_QUEUE', 'triggers-poll'),

    /*
    |--------------------------------------------------------------------------
    | Agent Fire Queue
    |--------------------------------------------------------------------------
    |
    | Agent-targeted events fire on the shared `ai-agent` queue instead: the
    | job blocks on a model call, so it needs that supervisor's concurrency
    | ceiling (provider rate limits).
    |
    */

    'agent_fire_queue' => env('TRIGGERS_AGENT_FIRE_QUEUE', 'ai-agent'),

    /*
    |--------------------------------------------------------------------------
    | Fire Timeout
    |--------------------------------------------------------------------------
    |
    | Seconds a `FireTriggerEvent` job may run.
    |
    */

    'fire_timeout_seconds' => (int) env('TRIGGERS_FIRE_TIMEOUT_SECONDS', 120),

    /*
    |--------------------------------------------------------------------------
    | Agent Fire Timeout
    |--------------------------------------------------------------------------
    |
    | Seconds an agent-targeted firing may run. The queue connection's
    | `retry_after` must stay above this, or a still-running turn is
    | dispatched a second time.
    |
    */

    'agent_fire_timeout_seconds' => (int) env('TRIGGERS_AGENT_FIRE_TIMEOUT_SECONDS', 320),

    /*
    |--------------------------------------------------------------------------
    | Fire Retries
    |--------------------------------------------------------------------------
    |
    | How many exceptions a firing may throw before its event is marked
    | failed, which counts once toward the circuit breaker.
    |
    */

    'fire_max_exceptions' => (int) env('TRIGGERS_FIRE_MAX_EXCEPTIONS', 5),

    /*
    |--------------------------------------------------------------------------
    | Fire Backoff
    |--------------------------------------------------------------------------
    |
    | Seconds to wait before each retry of a failed firing.
    |
    */

    'fire_backoff_seconds' => [10, 30, 90, 300, 900],

    /*
    |--------------------------------------------------------------------------
    | Fire Lock
    |--------------------------------------------------------------------------
    |
    | One firing per event at a time. `release_after_seconds` is how soon a
    | blocked copy retries; `expire_after_seconds` frees a lock whose worker
    | died.
    |
    */

    'fire_lock' => [
        'release_after_seconds' => (int) env('TRIGGERS_FIRE_LOCK_RELEASE_AFTER_SECONDS', 30),
        'expire_after_seconds' => (int) env('TRIGGERS_FIRE_LOCK_EXPIRE_AFTER_SECONDS', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Concurrent Runs
    |--------------------------------------------------------------------------
    |
    | Runs one workspace may have executing at once through its triggers (0 is
    | no limit). Events over the cap wait in the queue, `concurrency_release_
    | seconds` at a time, and are not dropped. A trigger can also set its own
    | cap with `config.max_concurrent_runs`.
    |
    */

    'max_concurrent_runs_per_workspace' => (int) env('TRIGGERS_MAX_CONCURRENT_RUNS_PER_WORKSPACE', 25),

    /*
    |--------------------------------------------------------------------------
    | Concurrency Release
    |--------------------------------------------------------------------------
    |
    | How many seconds an event over the concurrency cap waits in the queue
    | before it tries again.
    |
    */

    'concurrency_release_seconds' => (int) env('TRIGGERS_CONCURRENCY_RELEASE_SECONDS', 15),

    /*
    |--------------------------------------------------------------------------
    | Stuck Event Recovery
    |--------------------------------------------------------------------------
    |
    | `triggers:retry-stuck` (every 5 minutes) re-dispatches events left
    | queued or running longer than these grace periods (a lost job, a dead
    | worker). The periods must comfortably exceed normal processing time, or
    | the command races live work.
    |
    */

    'stuck' => [
        'queued_after_minutes' => (int) env('TRIGGERS_STUCK_QUEUED_AFTER_MINUTES', 10),
        'running_after_minutes' => (int) env('TRIGGERS_STUCK_RUNNING_AFTER_MINUTES', 15),
        'batch_size' => (int) env('TRIGGERS_STUCK_BATCH_SIZE', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Provider Event Retention
    |--------------------------------------------------------------------------
    |
    | Days an event is kept as the provider sent it, long enough to be routed
    | and, if needed, replayed.
    |
    */

    'provider_events_retention_days' => (int) env('TRIGGERS_PROVIDER_EVENTS_RETENTION_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Event History
    |--------------------------------------------------------------------------
    |
    | `triggers:prune-events` deletes events older than this many days. A
    | polling trigger's old events are compacted instead (payload dropped,
    | delivery id kept), so an item the endpoint still returns doesn't fire
    | again.
    |
    */

    'events_retention_days' => (int) env('TRIGGERS_EVENTS_RETENTION_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Prune Chunk
    |--------------------------------------------------------------------------
    |
    | How many event rows are deleted at a time.
    |
    */

    'prune_chunk' => (int) env('TRIGGERS_PRUNE_CHUNK', 1000),

    /*
    |--------------------------------------------------------------------------
    | Prune Time
    |--------------------------------------------------------------------------
    |
    | When `triggers:prune-events` runs each day (server time).
    |
    */

    'prune_at' => env('TRIGGERS_PRUNE_AT', '03:30'),

    /*
    |--------------------------------------------------------------------------
    | Instant Triggers
    |--------------------------------------------------------------------------
    |
    | Per-provider switches for push delivery; off, a trigger polls instead.
    | Push providers call /api/hooks/apps/{provider}, which must be reachable
    | over HTTPS at APP_URL. Apps connected with the member's own bot or key
    | (Telegram, Discord, Twilio, marketing, payments and project tools)
    | register their webhook through it and are on by default. Outlook, Drive,
    | Calendar, Sheets, Docs, GitHub, Linear and Jira register watches through
    | the connected account, so the switch is all they need; Linear and Jira
    | also need an account connected while their switch is on.
    |
    | Slack uses the signing secret of the `slack` connector's app, with its
    | Events API pointed at /api/hooks/apps/slack. Gmail and Forms need a
    | Pub/Sub topic whose push subscription calls their hook with
    | `?token={verification_token}`. Notion posts a verification token once
    | (logged); paste it back in Notion and set it here. YouTube uses Google's
    | WebSub hub and needs no Cloud setup.
    |
    */

    'push' => [
        'telegram' => ['enabled' => (bool) env('TRIGGERS_PUSH_TELEGRAM_ENABLED', true)],
        'discord' => ['enabled' => (bool) env('TRIGGERS_PUSH_DISCORD_ENABLED', true), 'max_age_seconds' => 300],
        'twilio' => ['enabled' => (bool) env('TRIGGERS_PUSH_TWILIO_ENABLED', true)],
        'typeform' => ['enabled' => (bool) env('TRIGGERS_PUSH_TYPEFORM_ENABLED', true)],
        'mailchimp' => ['enabled' => (bool) env('TRIGGERS_PUSH_MAILCHIMP_ENABLED', true)],
        'kit' => ['enabled' => (bool) env('TRIGGERS_PUSH_KIT_ENABLED', true)],
        'activecampaign' => ['enabled' => (bool) env('TRIGGERS_PUSH_ACTIVECAMPAIGN_ENABLED', true)],
        'resend' => ['enabled' => (bool) env('TRIGGERS_PUSH_RESEND_ENABLED', true)],
        'postmark' => ['enabled' => (bool) env('TRIGGERS_PUSH_POSTMARK_ENABLED', true)],
        'mailgun' => ['enabled' => (bool) env('TRIGGERS_PUSH_MAILGUN_ENABLED', true)],
        'stripe' => ['enabled' => (bool) env('TRIGGERS_PUSH_STRIPE_ENABLED', true)],
        'shopify' => ['enabled' => (bool) env('TRIGGERS_PUSH_SHOPIFY_ENABLED', true)],
        'trello' => ['enabled' => (bool) env('TRIGGERS_PUSH_TRELLO_ENABLED', true)],
        'asana' => ['enabled' => (bool) env('TRIGGERS_PUSH_ASANA_ENABLED', true)],
        'clickup' => ['enabled' => (bool) env('TRIGGERS_PUSH_CLICKUP_ENABLED', true)],
        'monday' => ['enabled' => (bool) env('TRIGGERS_PUSH_MONDAY_ENABLED', true)],
        'airtable' => ['enabled' => (bool) env('TRIGGERS_PUSH_AIRTABLE_ENABLED', true)],
        'pipedrive' => ['enabled' => (bool) env('TRIGGERS_PUSH_PIPEDRIVE_ENABLED', true)],
        'zoho' => ['enabled' => (bool) env('TRIGGERS_PUSH_ZOHO_ENABLED', true)],
        'zoho_desk' => ['enabled' => (bool) env('TRIGGERS_PUSH_ZOHO_DESK_ENABLED', true)],

        'slack' => [
            'enabled' => (bool) env('TRIGGERS_PUSH_SLACK_ENABLED', false),
            'signing_secret' => env('TRIGGERS_SLACK_SIGNING_SECRET', env('SLACK_SIGNING_SECRET')),
            'max_age_seconds' => 300,
        ],

        'gmail' => [
            'enabled' => (bool) env('TRIGGERS_PUSH_GMAIL_ENABLED', false),
            'topic' => env('TRIGGERS_GMAIL_PUBSUB_TOPIC'),
            'verification_token' => env('TRIGGERS_GMAIL_PUSH_TOKEN'),
        ],

        'outlook' => ['enabled' => (bool) env('TRIGGERS_PUSH_OUTLOOK_ENABLED', false)],
        'google_drive' => ['enabled' => (bool) env('TRIGGERS_PUSH_GOOGLE_DRIVE_ENABLED', false)],
        'google_calendar' => ['enabled' => (bool) env('TRIGGERS_PUSH_GOOGLE_CALENDAR_ENABLED', false)],
        'github' => ['enabled' => (bool) env('TRIGGERS_PUSH_GITHUB_ENABLED', false)],

        'google_sheets' => ['enabled' => (bool) env('TRIGGERS_PUSH_GOOGLE_SHEETS_ENABLED', false)],
        'google_docs' => ['enabled' => (bool) env('TRIGGERS_PUSH_GOOGLE_DOCS_ENABLED', false)],

        'google_forms' => [
            'enabled' => (bool) env('TRIGGERS_PUSH_GOOGLE_FORMS_ENABLED', false),
            'topic' => env('TRIGGERS_GOOGLE_FORMS_PUBSUB_TOPIC'),
            'verification_token' => env('TRIGGERS_GOOGLE_FORMS_PUSH_TOKEN'),
        ],

        'google_youtube' => [
            'enabled' => (bool) env('TRIGGERS_PUSH_GOOGLE_YOUTUBE_ENABLED', false),
            'hub_url' => env('TRIGGERS_YOUTUBE_WEBSUB_HUB', 'https://pubsubhubbub.appspot.com/subscribe'),
            'lease_seconds' => 432000,
        ],

        'notion' => [
            'enabled' => (bool) env('TRIGGERS_PUSH_NOTION_ENABLED', false),
            'verification_token' => env('TRIGGERS_NOTION_VERIFICATION_TOKEN'),
        ],

        'linear' => [
            'enabled' => (bool) env('TRIGGERS_PUSH_LINEAR_ENABLED', false),
            'max_age_seconds' => 300,
        ],

        'jira' => ['enabled' => (bool) env('TRIGGERS_PUSH_JIRA_ENABLED', false)],
    ],

    /*
    |--------------------------------------------------------------------------
    | Agent Follow-Ups
    |--------------------------------------------------------------------------
    |
    | An agent can schedule itself to come back to a conversation later ("I'll
    | check this PR again tomorrow at 9"): `ScheduleFollowUpTool` creates a
    | schedule trigger that continues the same conversation. These bound how
    | many it can have waiting, how far ahead a one-time follow-up may be, and
    | how often a repeating one may run.
    |
    */

    'agent_follow_ups' => [
        'max_active_per_agent' => (int) env('TRIGGERS_AGENT_FOLLOW_UPS_MAX_ACTIVE', 25),
        'max_days_ahead' => (int) env('TRIGGERS_AGENT_FOLLOW_UPS_MAX_DAYS_AHEAD', 365),
        'min_interval_minutes' => (int) env('TRIGGERS_AGENT_FOLLOW_UPS_MIN_INTERVAL_MINUTES', 60),
    ],

];
