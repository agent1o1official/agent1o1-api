<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Campaign Size
    |--------------------------------------------------------------------------
    |
    | Guard rails for Super Admin email campaigns. A campaign above this many
    | recipients is refused outright.
    |
    */

    'max_recipients' => (int) env('BROADCAST_MAX_RECIPIENTS', 50000),

    /*
    |--------------------------------------------------------------------------
    | Daily Limit
    |--------------------------------------------------------------------------
    |
    | The most emails the whole platform may queue in a UTC day, across every
    | campaign.
    |
    */

    'daily_limit' => (int) env('BROADCAST_DAILY_LIMIT', 100000),

    /*
    |--------------------------------------------------------------------------
    | Send Rate
    |--------------------------------------------------------------------------
    |
    | Campaign mail leaves at this many messages per second, so a campaign
    | never starves other queues of the mail provider's quota.
    |
    */

    'rate_per_second' => (int) env('BROADCAST_RATE_PER_SECOND', 5),

    /*
    |--------------------------------------------------------------------------
    | Chunk Size
    |--------------------------------------------------------------------------
    |
    | How many recipients `SendBroadcastCampaignJob` loads at a time.
    |
    */

    'chunk_size' => 500,

    /*
    |--------------------------------------------------------------------------
    | Stalled Campaigns
    |--------------------------------------------------------------------------
    |
    | A `sending` campaign untouched this long is picked up again by
    | `broadcasts:dispatch-due`, which resumes it without re-mailing anyone.
    |
    */

    'stalled_after_minutes' => 10,

    /*
    |--------------------------------------------------------------------------
    | Test Sends
    |--------------------------------------------------------------------------
    |
    | How many test sends one super admin may make per hour.
    |
    */

    'test_sends_per_hour' => 10,

    /*
    |--------------------------------------------------------------------------
    | Maintenance Window
    |--------------------------------------------------------------------------
    |
    | While a published maintenance notice with `blocks_writes` is open, every
    | request that changes data is answered with 503, except the `allow` paths
    | (`Request::is()` patterns). Signing in, billing and inbound webhooks
    | stay up, so people can still get in and pay and no outside event is
    | lost. The Super Admin API is never blocked.
    |
    */

    'maintenance' => [
        'allow' => [
            'api/v1/auth/*',
            'api/v1/billing/*',
            'api/v1/announcements*',
            'api/v1/communication-preferences',
            'api/v1/broadcasts/*',
            'api/v1/notifications/unsubscribe/*',
            'api/broadcasting/auth',
            'api/hooks/*',
            'api/stripe/*',
            'api/slack/*',
            'api/oauth/*',
        ],
    ],

];
