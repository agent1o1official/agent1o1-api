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
    ],

    'hosted' => [
        // Messages a page answers per day across all its visitors. Pages can
        // set a lower limit; never a higher one.
        'daily_message_limit' => (int) env('AGENT_PAGE_DAILY_MESSAGES', 500),

        // Messages one visitor's conversation may hold before they start a new one.
        'messages_per_conversation' => 50,

        // Longest message a visitor can send.
        'max_message_chars' => 4_000,

        // How long an unlocked password-protected page stays unlocked.
        'access_hours' => 12,

        // Cloudflare Turnstile: when the secret is set, starting a
        // conversation needs a passed challenge (the web app needs the
        // matching VITE_TURNSTILE_SITE_KEY).
        'turnstile_secret' => env('TURNSTILE_SECRET_KEY'),
    ],

];
