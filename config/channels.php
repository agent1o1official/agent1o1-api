<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Streaming Replies
    |--------------------------------------------------------------------------
    |
    | Where agents answer outside the app. Replies fill in the "working on it"
    | message as the agent writes, on channels that can edit a message (Slack,
    | Teams, Discord, Telegram), at most every `interval_seconds` to stay
    | inside rate limits, with a preview of up to `max_preview_chars`.
    |
    */

    'streaming' => [
        'enabled' => (bool) env('CHANNEL_STREAMING', true),
        'interval_seconds' => (float) env('CHANNEL_STREAMING_INTERVAL', 1.5),
        'max_preview_chars' => 1500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Slack
    |--------------------------------------------------------------------------
    |
    | The Slack app itself is configured in config/assistant.php. With
    | `native_streaming`, answers use Slack's own streaming instead of editing
    | the placeholder. Answers of at least `canvas_min_chars` go into a
    | canvas, with their opening and a link in the thread (0 keeps every
    | answer a message).
    |
    */

    'slack' => [
        'native_streaming' => (bool) env('SLACK_NATIVE_STREAMING', true),

        'canvas_min_chars' => (int) env('SLACK_CANVAS_MIN_CHARS', 4000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Email
    |--------------------------------------------------------------------------
    |
    | Agents get <address>@<domain>, delivered to /api/hooks/assistant/email.
    | `reserved` lists addresses no agent may take, alongside the assistant's
    | own. `authserv_id` is the receiving server's id in
    | Authentication-Results: only its results prove a sender by DKIM or
    | DMARC; left empty, a sender is proven by Received-SPF alone.
    |
    */

    'email' => [
        'domain' => env('AGENT_EMAIL_DOMAIN', env('ASSISTANT_INBOUND_DOMAIN', 'agent1o1.com')),

        'reserved' => ['abuse', 'admin', 'administrator', 'billing', 'help', 'hostmaster', 'info', 'mailer-daemon', 'noreply', 'no-reply', 'postmaster', 'root', 'security', 'support', 'webmaster'],

        'max_body_chars' => 20_000,

        'authserv_id' => env('AGENT_EMAIL_AUTHSERV_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hosted Pages
    |--------------------------------------------------------------------------
    |
    | Limits for an agent's public page. `daily_message_limit` covers all its
    | visitors (pages may set a lower one), the per-address limits stop one
    | visitor using up the day, and `attachments` allows fewer and smaller
    | files than the app. Unlocked password-protected pages stay open for
    | `access_hours`. With `turnstile_secret` set, starting a conversation
    | needs a passed Cloudflare Turnstile challenge.
    |
    */

    'hosted' => [
        'daily_message_limit' => (int) env('AGENT_PAGE_DAILY_MESSAGES', 500),

        'messages_per_conversation' => 50,

        'starts_per_address_per_day' => (int) env('AGENT_PAGE_STARTS_PER_ADDRESS', 30),
        'messages_per_address_per_day' => (int) env('AGENT_PAGE_MESSAGES_PER_ADDRESS', 150),

        'max_message_chars' => 4_000,

        'attachments' => [
            'max_files' => (int) env('AGENT_PAGE_ATTACHMENTS_MAX_FILES', 4),
            'max_kilobytes' => (int) env('AGENT_PAGE_ATTACHMENTS_MAX_KILOBYTES', 10_240),
            'max_per_conversation' => (int) env('AGENT_PAGE_ATTACHMENTS_PER_CONVERSATION', 20),
        ],

        'access_hours' => 12,

        'turnstile_secret' => env('TURNSTILE_SECRET_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Microsoft Teams
    |--------------------------------------------------------------------------
    |
    | The platform's Microsoft Teams bot (an Azure Bot). Leave the app id
    | empty to hide Teams. Messaging endpoint: /api/hooks/channels/teams.
    | `token_tenant` is `botframework.com` for a multi-tenant bot, or the
    | Azure tenant id for a single-tenant one.
    |
    */

    'teams' => [
        'app_id' => env('TEAMS_APP_ID'),
        'app_password' => env('TEAMS_APP_PASSWORD'),

        'token_tenant' => env('TEAMS_TOKEN_TENANT', 'botframework.com'),

        'app_name' => env('TEAMS_APP_NAME', env('APP_NAME', 'agent1o1')),
        'accent_color' => env('TEAMS_ACCENT_COLOR', '#4F46E5'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Discord
    |--------------------------------------------------------------------------
    |
    | The platform's Discord app. Leave the application id empty to hide
    | Discord. Interactions endpoint: /api/hooks/channels/discord. The default
    | `permissions` are View Channels, Send Messages, Send Messages in
    | Threads, Embed Links, Read Message History and Use Application Commands.
    |
    */

    'discord' => [
        'application_id' => env('DISCORD_APPLICATION_ID'),
        'public_key' => env('DISCORD_PUBLIC_KEY'),
        'bot_token' => env('DISCORD_BOT_TOKEN'),
        'client_secret' => env('DISCORD_CLIENT_SECRET'),

        'permissions' => env('DISCORD_PERMISSIONS', '277025475584'),
    ],

];
