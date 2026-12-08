<?php

/*
|--------------------------------------------------------------------------
| Agent channels
|--------------------------------------------------------------------------
|
| Where agents answer outside the app. Slack runs on the assistant's Slack
| app (config/assistant.php); email and hosted pages are configured here.
|
*/

return [

    // Replies fill in the "working on it" message as the agent writes, on
    // channels that can edit a message (Slack, Teams, Discord, Telegram).
    // An edit at most this often per reply, to stay inside rate limits.
    'streaming' => [
        'enabled' => (bool) env('CHANNEL_STREAMING', true),
        'interval_seconds' => (float) env('CHANNEL_STREAMING_INTERVAL', 1.5),
        // Longest preview shown while writing; the finished reply is whole.
        'max_preview_chars' => 1500,
    ],

    'slack' => [
        // Show agent answers with Slack's own streaming (`chat.startStream`)
        // rather than editing the placeholder. Off falls back to edits.
        'native_streaming' => (bool) env('SLACK_NATIVE_STREAMING', true),

        // Answers at least this long go into a Slack canvas, with their
        // opening and a link in the thread. 0 keeps every answer a message.
        'canvas_min_chars' => (int) env('SLACK_CANVAS_MIN_CHARS', 4000),
    ],

    'email' => [
        // Agents get <address>@<domain>. The inbound mail provider must
        // deliver this domain to /api/hooks/assistant/email (the assistant's
        // own inbound webhook, which hands agent mail on).
        'domain' => env('AGENT_EMAIL_DOMAIN', env('ASSISTANT_INBOUND_DOMAIN', 'agent1o1.com')),

        // Addresses no agent may take: mail infrastructure, abuse desks and
        // anything that reads as the platform itself. The assistant's own
        // address and aliases are reserved too (`AgentEmailAddresses`).
        'reserved' => ['abuse', 'admin', 'administrator', 'billing', 'help', 'hostmaster', 'info', 'mailer-daemon', 'noreply', 'no-reply', 'postmaster', 'root', 'security', 'support', 'webmaster'],

        // Longest message body handed to the agent.
        'max_body_chars' => 20_000,

        // The receiving server's id in Authentication-Results (the part
        // before the first `;`). Only its results prove a sender by DKIM or
        // DMARC; left empty, a sender is proven by Received-SPF alone.
        'authserv_id' => env('AGENT_EMAIL_AUTHSERV_ID'),
    ],

    'hosted' => [
        // Messages a page answers per day across all its visitors. Pages can
        // set a lower limit; never a higher one.
        'daily_message_limit' => (int) env('AGENT_PAGE_DAILY_MESSAGES', 500),

        // Messages one visitor's conversation may hold before they start a new one.
        'messages_per_conversation' => 50,

        // What one address may do on one page in a day, so a single visitor
        // can't use up the page's whole day on their own.
        'starts_per_address_per_day' => (int) env('AGENT_PAGE_STARTS_PER_ADDRESS', 30),
        'messages_per_address_per_day' => (int) env('AGENT_PAGE_MESSAGES_PER_ADDRESS', 150),

        // Longest message a visitor can send.
        'max_message_chars' => 4_000,

        // Files a visitor can send with a message, on pages that accept
        // them: the same types as chat attachments in the app
        // (`artifacts.message_attachments`), but fewer and smaller, as
        // anyone with the link can send them.
        'attachments' => [
            'max_files' => (int) env('AGENT_PAGE_ATTACHMENTS_MAX_FILES', 4),
            'max_kilobytes' => (int) env('AGENT_PAGE_ATTACHMENTS_MAX_KILOBYTES', 10_240),
            // Files one conversation may hold in all.
            'max_per_conversation' => (int) env('AGENT_PAGE_ATTACHMENTS_PER_CONVERSATION', 20),
        ],

        // How long an unlocked password-protected page stays unlocked.
        'access_hours' => 12,

        // Cloudflare Turnstile: when the secret is set, starting a
        // conversation needs a passed challenge (the web app needs the
        // matching VITE_TURNSTILE_SITE_KEY).
        'turnstile_secret' => env('TURNSTILE_SECRET_KEY'),
    ],

    // The platform's Microsoft Teams bot (an Azure Bot). Leave the app id
    // empty to hide Teams. Messaging endpoint: /api/hooks/channels/teams.
    'teams' => [
        'app_id' => env('TEAMS_APP_ID'),
        'app_password' => env('TEAMS_APP_PASSWORD'),

        // Where the bot's tokens come from: `botframework.com` for a
        // multi-tenant bot, the Azure tenant id for a single-tenant one.
        'token_tenant' => env('TEAMS_TOKEN_TENANT', 'botframework.com'),

        // The name and colour the Teams app package shows.
        'app_name' => env('TEAMS_APP_NAME', env('APP_NAME', 'agent1o1')),
        'accent_color' => env('TEAMS_ACCENT_COLOR', '#4F46E5'),
    ],

    // The platform's Discord app. Leave the application id empty to hide
    // Discord. Interactions endpoint: /api/hooks/channels/discord.
    'discord' => [
        'application_id' => env('DISCORD_APPLICATION_ID'),
        'public_key' => env('DISCORD_PUBLIC_KEY'),
        'bot_token' => env('DISCORD_BOT_TOKEN'),
        'client_secret' => env('DISCORD_CLIENT_SECRET'),

        // View Channels, Send Messages, Send Messages in Threads, Embed
        // Links, Read Message History, Use Application Commands.
        'permissions' => env('DISCORD_PERMISSIONS', '277025475584'),
    ],

];
