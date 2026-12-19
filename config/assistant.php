<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brand
    |--------------------------------------------------------------------------
    |
    | The personal assistant's public identity. This is the only place the
    | brand name may appear: code, tables, routes and prompts stay neutral
    | ("assistant") and read it through `BrandRepository`, so a rename is an
    | `.env` change. See docs/ASSISTANT_BRANDING_PLAN.md.
    |
    | Feature names may contain `:name`, replaced with the brand name.
    |
    */

    'brand' => [
        'name' => env('ASSISTANT_NAME', 'Orb'),
        'tagline' => env('ASSISTANT_TAGLINE', 'Your personal AI agent'),
        'description' => env('ASSISTANT_DESCRIPTION', 'Reads your apps, preps your day and handles your inbox.'),
        'emoji' => env('ASSISTANT_EMOJI', '🔮'),
        'color' => env('ASSISTANT_COLOR', '#7C3AED'),
        'icon_url' => env('ASSISTANT_ICON_URL', '/brand/assistant/icon.svg'),
        'avatar_url' => env('ASSISTANT_AVATAR_URL', '/brand/assistant/icon.svg'),

        'features' => [
            'daily' => env('ASSISTANT_FEATURE_DAILY', ':name Daily'),
            'inbox' => env('ASSISTANT_FEATURE_INBOX', ':name Inbox'),
            'meeting_prep' => env('ASSISTANT_FEATURE_PREP', ':name Prep'),
            'situations' => env('ASSISTANT_FEATURE_SITUATIONS', 'Situations'),
        ],

        'email_local_part' => env('ASSISTANT_EMAIL', 'orb'),
        'email_aliases' => array_values(array_filter(array_map('trim', explode(',', (string) env('ASSISTANT_EMAIL_ALIASES', ''))))),
        'inbound_domain' => env('ASSISTANT_INBOUND_DOMAIN', 'agent1o1.com'),
        'sms_signature' => env('ASSISTANT_SMS_SIGNATURE', '- :name'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | Size caps on what owners and the model can store. Every saved memory is
    | sent on every turn, so memories are kept few and short.
    |
    */

    'limits' => [
        'instructions_max_chars' => 4000,
        'session_title_max_chars' => 120,
        'message_max_chars' => 20000,
        'style_max_chars' => 2000,
        'feedback_comment_max_chars' => 1000,

        'memory_key_max_chars' => 64,
        'memory_value_max_chars' => 500,
        'memories_max' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Runtime
    |--------------------------------------------------------------------------
    |
    | The model a turn uses when the owner hasn't picked one: the `catalog`
    | entry's routes, or the raw `provider` and `model` if it has none.
    | `max_steps` caps model calls per turn, and a tool failing
    | `max_tool_failures_per_turn` times is refused so the model explains
    | instead. Turns run on the `redis-assistant` connection, and
    | `job_timeout` must stay below its `retry_after`.
    |
    */

    'runtime' => [
        'catalog' => env('ASSISTANT_MODEL_CATALOG', 'personal-assistant'),
        'provider' => env('ASSISTANT_PROVIDER', 'anthropic'),
        'model' => env('ASSISTANT_MODEL'),

        'max_steps' => (int) env('ASSISTANT_MAX_STEPS', 100),

        'max_tool_failures_per_turn' => 3,

        'history_limit' => 60,

        'replayed_result_chars' => 4000,

        'turn_stale_after_minutes' => 30,

        'queue_connection' => env('ASSISTANT_QUEUE_CONNECTION', 'redis-assistant'),
        'queue' => 'ai-assistant',

        'job_timeout' => 1200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Context Window
    |--------------------------------------------------------------------------
    |
    | Older messages are folded into a recap once a conversation has more than
    | `compact_after_messages`, or fills `compact_at_ratio` of the model's
    | window. The latest `keep_recent_messages` are always kept word for word,
    | and `default_window_tokens` is used when the model doesn't state its
    | window.
    |
    */

    'context' => [
        'compact_after_messages' => 40,
        'compact_at_ratio' => 0.8,

        'keep_recent_messages' => 12,

        'default_window_tokens' => 128000,

        'chars_per_token' => 4,
    ],

    /*
    |--------------------------------------------------------------------------
    | Transcription
    |--------------------------------------------------------------------------
    |
    | The provider and model that turn voice messages into text, and the
    | largest recording accepted, in kilobytes.
    |
    */

    'transcription' => [
        'provider' => env('ASSISTANT_TRANSCRIPTION_PROVIDER', 'openai'),
        'model' => env('ASSISTANT_TRANSCRIPTION_MODEL'),
        'max_kilobytes' => 25600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Briefings
    |--------------------------------------------------------------------------
    |
    | The daily report. The first one looks back `first_run_lookback_hours`,
    | each connected app gives at most `max_items_per_source` items to keep
    | the prompt bounded, and the writer gets a longer timeout than a chat
    | reply.
    |
    */

    'briefings' => [
        'first_run_lookback_hours' => 16,

        'max_items_per_source' => 25,

        'max_situations' => 5,

        'writer_timeout_seconds' => 180,
        'max_connectors' => 50,
        'instructions_max_chars' => 4000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Meetings
    |--------------------------------------------------------------------------
    |
    | Calendar sync and Meeting Prep: how many days ahead meetings are synced,
    | and how far back and how much email and files with the attendees go into
    | a prep.
    |
    */

    'meetings' => [
        'sync_days' => 7,
        'default_minutes_before' => 30,

        'email_lookback_days' => 90,
        'max_emails' => 10,
        'max_files' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Inbox
    |--------------------------------------------------------------------------
    |
    | Labelling and reply drafting for connected mailboxes. Labels below
    | `min_confidence` are dropped, each check handles up to
    | `max_messages_per_check` new messages per mailbox, and `past_replies` to
    | the same sender are used to match the owner's voice.
    |
    */

    'inbox' => [
        'max_labels' => 25,
        'max_labels_per_message' => 5,

        'min_confidence' => 0.6,

        'max_messages_per_check' => 20,

        'past_replies' => 3,

        'drafting_instructions_max_chars' => 2000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Follow-Ups
    |--------------------------------------------------------------------------
    |
    | How many email threads are watched for a reply at once, and the longest
    | wait, in days.
    |
    */

    'follow_ups' => [
        'max_pending' => 50,
        'max_days' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Triggers
    |--------------------------------------------------------------------------
    |
    | The assistant's own triggers. A trigger switches itself off after
    | `max_consecutive_failures` failed runs in a row. Workflow and agent
    | triggers are configured in config/triggers.php.
    |
    */

    'triggers' => [
        'max_per_assistant' => 50,

        'max_consecutive_failures' => 3,

        'webhook_rate_per_minute' => 100,
        'webhook_payload_max_chars' => 10000,
        'prompt_max_chars' => 4000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Code Sandbox
    |--------------------------------------------------------------------------
    |
    | The cloud computer the assistant runs code on (E2B). Leave the key empty
    | to turn code running off. A conversation's computer is deleted after
    | `idle_seconds` idle, and `run_timeout_seconds` and `max_output_chars`
    | bound one run and what reaches the model.
    |
    */

    'sandbox' => [
        'provider' => 'e2b',
        'api_key' => env('E2B_API_KEY'),
        'api_url' => env('E2B_API_URL', 'https://api.e2b.dev'),
        'domain' => env('E2B_DOMAIN', 'e2b.app'),
        'template' => env('E2B_TEMPLATE', 'code-interpreter-v1'),

        'idle_seconds' => 900,

        'run_timeout_seconds' => 600,
        'max_output_chars' => 20000,
        'max_file_kilobytes' => 20480,

        'credits_per_minute' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Channels
    |--------------------------------------------------------------------------
    |
    | Email: `inbound_token` is the secret the inbound mail provider puts in
    | the webhook URL, and only mail that passed SPF or DKIM is acted on.
    |
    | Slack: the platform's app, installed per workspace with "Add to Slack";
    | leave it empty to hide Slack. `scopes` are requested at install (files,
    | the Agents panel, link previews, canvases), and installs missing any
    | `agent_scopes` are asked to reinstall.
    |
    | SMS (Twilio): leave the SID empty to hide SMS. A text within
    | `continue_within_minutes` continues the last conversation, one after
    | `new_after_days` starts a new one, and in between the model decides.
    |
    */

    'channels' => [
        'email' => [
            'inbound_token' => env('ASSISTANT_EMAIL_INBOUND_TOKEN'),

            'require_authentication' => (bool) env('ASSISTANT_EMAIL_REQUIRE_AUTH', true),
        ],

        'slack' => [
            'client_id' => env('ASSISTANT_SLACK_CLIENT_ID'),
            'client_secret' => env('ASSISTANT_SLACK_CLIENT_SECRET'),
            'signing_secret' => env('ASSISTANT_SLACK_SIGNING_SECRET'),
            'scopes' => 'app_mentions:read,assistant:write,canvases:write,channels:history,channels:read,chat:write,commands,files:read,groups:history,groups:read,im:history,im:read,im:write,links:read,links:write,reactions:write,users:read,users:read.email',

            'agent_scopes' => 'app_mentions:read,channels:history,channels:read,commands,groups:history,groups:read,reactions:write',

            'command' => env('ASSISTANT_SLACK_COMMAND', '/agent1o1'),

            'suggested_prompts' => [
                ['title' => 'What can you do?', 'message' => 'What can you help me with?'],
                ['title' => 'Plan my day', 'message' => 'What\'s on my plate today?'],
            ],
        ],

        'sms' => [
            'account_sid' => env('TWILIO_ACCOUNT_SID'),
            'auth_token' => env('TWILIO_AUTH_TOKEN'),
            'from' => env('ASSISTANT_SMS_FROM'),

            'webhook_url' => env('ASSISTANT_SMS_WEBHOOK_URL'),

            'code_minutes' => 10,
            'resend_seconds' => 60,
            'attempts_per_code' => 5,
            'codes_per_hour' => 5,

            'chunk_chars' => 1500,
            'max_chunks' => 6,
            'per_minute' => 20,
            'per_hour' => 200,

            'continue_within_minutes' => 20,
            'new_after_days' => 7,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Approvals
    |--------------------------------------------------------------------------
    |
    | How long, in minutes, an action waiting for the owner's approval stays
    | open.
    |
    */

    'approvals' => [
        'ttl_minutes' => (int) env('ASSISTANT_APPROVAL_TTL_MINUTES', 1440),
    ],

];
