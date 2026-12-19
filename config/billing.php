<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Plan
    |--------------------------------------------------------------------------
    |
    | The plan a workspace falls back to when it has no valid subscription,
    | because it never subscribed or its subscription lapsed. A missing or
    | inactive slug resolves to no plan, which is unlimited, so a half-seeded
    | install fails open rather than locking every workspace out.
    |
    */

    'default_plan' => env('BILLING_DEFAULT_PLAN', 'free'),

    /*
    |--------------------------------------------------------------------------
    | Free Credits
    |--------------------------------------------------------------------------
    |
    | Who receives the free plan's monthly credits. With `one_per_owner`, only
    | the owner's first workspace gets them; any other free workspace starts
    | at 0. Every key in this and the next two options can be overridden from
    | Super Admin without a deploy.
    |
    */

    'free_credits' => [
        'one_per_owner' => (bool) env('BILLING_FREE_CREDITS_ONE_PER_OWNER', true),
        'require_verified_email' => (bool) env('BILLING_FREE_CREDITS_REQUIRE_VERIFIED_EMAIL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Trials
    |--------------------------------------------------------------------------
    |
    | How often a free trial can be started: once per user, once per card, and
    | never on a prepaid card.
    |
    */

    'trials' => [
        'one_per_user' => (bool) env('BILLING_TRIALS_ONE_PER_USER', true),
        'one_per_card' => (bool) env('BILLING_TRIALS_ONE_PER_CARD', true),
        'block_prepaid_cards' => (bool) env('BILLING_TRIALS_BLOCK_PREPAID_CARDS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Abuse Checks
    |--------------------------------------------------------------------------
    |
    | `enforce` applies the free-credit abuse checks, `shadow` only records
    | what they would have denied so they can be tuned on real traffic, and
    | `off` skips them.
    |
    | Supported: "enforce", "shadow", "off"
    |
    */

    'abuse' => [
        'enforcement' => env('FREE_CREDIT_ENFORCEMENT', 'enforce'),
        'max_free_claims_per_network_per_day' => (int) env('BILLING_MAX_FREE_CLAIMS_PER_NETWORK_PER_DAY', 3),
        'block_disposable_email' => (bool) env('BILLING_BLOCK_DISPOSABLE_EMAIL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Cost Guardrails
    |--------------------------------------------------------------------------
    |
    | The platform-wide breaker on model cost paid on platform keys. Once free
    | and trial workspaces together pass `free_tier_daily_budget_usd` in a UTC
    | day, their new runs pause until the next day; paying workspaces are
    | never paused by it. Per-plan limits live on the plan.
    |
    */

    'guardrails' => [
        'enabled' => (bool) env('BILLING_GUARDRAILS_ENABLED', true),
        'free_tier_daily_budget_usd' => env('FREE_TIER_DAILY_BUDGET_USD') === null ? null : (float) env('FREE_TIER_DAILY_BUDGET_USD'),
        'free_tier_spend_cache_seconds' => (int) env('BILLING_FREE_TIER_SPEND_CACHE_SECONDS', 30),
        'kill_switch' => env('BILLING_KILL_SWITCH', 'off'),
        'platform_daily_budget_usd' => env('PLATFORM_DAILY_AI_BUDGET_USD') === null ? null : (float) env('PLATFORM_DAILY_AI_BUDGET_USD'),
        'platform_hard_stop_ratio' => (float) env('PLATFORM_AI_HARD_STOP_RATIO', 1.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Trial Ending Warning
    |--------------------------------------------------------------------------
    |
    | How many days before `trial_ends_at` `billing:notify-trial-ending` warns
    | a workspace that its trial is about to convert to a paid charge.
    |
    */

    'trial_ending_warning_days' => (int) env('BILLING_TRIAL_ENDING_WARNING_DAYS', 3),

    /*
    |--------------------------------------------------------------------------
    | Subscription Ending Warning
    |--------------------------------------------------------------------------
    |
    | How many days before a canceled subscription (or granted plan time) runs
    | out `billing:notify-subscription-ending` reminds the workspace.
    |
    */

    'subscription_ending_warning_days' => (int) env('BILLING_SUBSCRIPTION_ENDING_WARNING_DAYS', 3),

    /*
    |--------------------------------------------------------------------------
    | Cancellation Flow
    |--------------------------------------------------------------------------
    |
    | The one discount the cancellation flow may offer a customer who says the
    | plan costs too much: `discount_percent` off for `discount_months`
    | monthly invoices. Set the percent to 0 to never offer a discount. A
    | workspace is offered it at most once every `offer_cooldown_months`.
    |
    */

    'cancellation' => [
        'discount_percent' => (int) env('BILLING_CANCELLATION_DISCOUNT_PERCENT', 5),
        'discount_months' => (int) env('BILLING_CANCELLATION_DISCOUNT_MONTHS', 3),
        'offer_cooldown_months' => (int) env('BILLING_CANCELLATION_OFFER_COOLDOWN_MONTHS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | Billing Intervals
    |--------------------------------------------------------------------------
    |
    | Turning an interval off withdraws it from sale across every plan at
    | once, without editing each plan's `enabled_intervals`. It only blocks
    | new purchases: workspaces already entitled keep what they paid for.
    |
    */

    'intervals' => [
        'monthly' => (bool) env('BILLING_INTERVAL_MONTHLY_ENABLED', true),
        'quarterly' => (bool) env('BILLING_INTERVAL_QUARTERLY_ENABLED', true),
        'yearly' => (bool) env('BILLING_INTERVAL_YEARLY_ENABLED', true),
        'lifetime' => (bool) env('BILLING_INTERVAL_LIFETIME_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Credit Packs
    |--------------------------------------------------------------------------
    |
    | One-time credit top-ups. Checkout is built from `price_cents` directly,
    | so no Stripe Dashboard setup is needed to add or resize a pack.
    | Purchased credits land in the workspace's non-expiring top-up pool.
    |
    */

    'packs' => [
        'small' => [
            'label' => '1,000 credits',
            'credits' => 1000,
            'price_cents' => 900,
        ],

        'medium' => [
            'label' => '5,000 credits',
            'credits' => 5000,
            'price_cents' => 3900,
        ],

        'large' => [
            'label' => '20,000 credits',
            'credits' => 20000,
            'price_cents' => 12900,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Credit Overage
    |--------------------------------------------------------------------------
    |
    | Billing past a workspace's monthly credits, for workspaces that opt in
    | on plans with the `credit_overage` feature. `default_limit` caps a
    | period's overage credits ($5,000 by default; null for no cap, the
    | Enterprise case). `credit_value_usd` is kept above
    | `billing.credit_value_usd` so the card fee is covered, and invoices
    | under `minimum_invoice_cents` roll into the next run.
    |
    */

    'overage' => [
        'default_limit' => is_numeric(env('BILLING_OVERAGE_DEFAULT_LIMIT', 1_000_000))
            ? (int) env('BILLING_OVERAGE_DEFAULT_LIMIT', 1_000_000)
            : null,
        'minimum_invoice_cents' => (int) env('BILLING_OVERAGE_MINIMUM_INVOICE_CENTS', 50),
        'credit_value_usd' => (float) env('BILLING_OVERAGE_CREDIT_VALUE_USD', 0.0065),
    ],

    /*
    |--------------------------------------------------------------------------
    | Credit Notifications
    |--------------------------------------------------------------------------
    |
    | The usage thresholds, as a percentage of the period's credits, a
    | workspace is notified at until it sets its own. `maximum_thresholds`
    | caps how many it may set, so one busy period can't send 100 emails.
    |
    */

    'credit_notifications' => [
        'default_thresholds' => [75, 90],
        'maximum_thresholds' => (int) env('BILLING_CREDIT_NOTIFICATION_MAX_THRESHOLDS', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Node Credit Costs
    |--------------------------------------------------------------------------
    |
    | Flat credits a workflow node's type adds on top of the base 1 credit per
    | run; a type left out costs nothing extra. `run_code` covers its
    | sandbox's infra cost, and `agent` is charged on top of the agent's own
    | token cost. Add future surcharges here instead of changing
    | `CreditMeter`.
    |
    */

    'node_costs' => [
        'run_code' => (int) env('BILLING_NODE_COST_RUN_CODE', 3),
        'agent' => (int) env('BILLING_NODE_COST_AGENT', 3),
        'ai_image' => (int) env('BILLING_NODE_COST_AI_IMAGE', 10),
        'ai_speech' => (int) env('BILLING_NODE_COST_AI_SPEECH', 3),
        'ai_transcribe' => (int) env('BILLING_NODE_COST_AI_TRANSCRIBE', 3),
        'web_scrape' => (int) env('BILLING_NODE_COST_WEB_SCRAPE', 1),
        'page_to_markdown' => (int) env('BILLING_NODE_COST_PAGE_TO_MARKDOWN', 1),
        'brave_search_web' => (int) env('BILLING_NODE_COST_SEARCH', 1),
        'brave_search_news' => (int) env('BILLING_NODE_COST_SEARCH', 1),
        'tavily_search' => (int) env('BILLING_NODE_COST_SEARCH', 1),
        'tavily_extract' => (int) env('BILLING_NODE_COST_SEARCH_EXTRACT', 2),
        'hunter_domain_search' => (int) env('BILLING_NODE_COST_ENRICHMENT', 2),
        'hunter_find_email' => (int) env('BILLING_NODE_COST_ENRICHMENT', 2),
        'hunter_verify_email' => (int) env('BILLING_NODE_COST_ENRICHMENT', 2),
        'hunter_find_company' => (int) env('BILLING_NODE_COST_ENRICHMENT', 2),
        'apollo_enrich_person' => (int) env('BILLING_NODE_COST_ENRICHMENT', 2),
        'apollo_enrich_company' => (int) env('BILLING_NODE_COST_ENRICHMENT', 2),
        'google_maps_search_places' => (int) env('BILLING_NODE_COST_MAPS', 1),
        'google_maps_get_place' => (int) env('BILLING_NODE_COST_MAPS', 1),
        'google_maps_geocode' => (int) env('BILLING_NODE_COST_MAPS', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Credit Value
    |--------------------------------------------------------------------------
    |
    | What one credit is worth in USD ($1 buys 200 credits). `CreditMeter`
    | divides a model call's real dollar cost by this to get its credit price,
    | rounded up.
    |
    */

    'credit_value_usd' => (float) env('BILLING_CREDIT_VALUE_USD', 0.005),

    /*
    |--------------------------------------------------------------------------
    | Orchestration Fee
    |--------------------------------------------------------------------------
    |
    | The surcharge for running the agent loop itself, applied to an agent
    | turn's reasoning, tool call and compute credits. Workflow runs never
    | carry this fee.
    |
    */

    'orchestration_fee_rate' => (float) env('BILLING_ORCHESTRATION_FEE_RATE', 0.08),

    /*
    |--------------------------------------------------------------------------
    | Credit Reservations
    |--------------------------------------------------------------------------
    |
    | Work in flight holds credits so the pre-flight check sees them: an agent
    | turn holds `agent_turn_credits` and an AI step `ai_step_credits`, both
    | typical charges rather than worst cases. A hold never released expires
    | after `ttl_minutes`.
    |
    */

    'reservations' => [
        'enabled' => (bool) env('BILLING_RESERVATIONS_ENABLED', true),
        'agent_turn_credits' => (int) env('BILLING_RESERVE_AGENT_TURN_CREDITS', 40),
        'ai_step_credits' => (int) env('BILLING_RESERVE_AI_STEP_CREDITS', 15),
        'ttl_minutes' => (int) env('BILLING_RESERVATION_TTL_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Real-Time Node Billing
    |--------------------------------------------------------------------------
    |
    | When on, each workflow step is charged as soon as it finishes instead of
    | when the whole run ends, so the balance a long loop sees is current.
    |
    */

    'realtime_node_billing' => (bool) env('BILLING_REALTIME_NODE_BILLING', true),

    /*
    |--------------------------------------------------------------------------
    | BYOK Orchestration Fee
    |--------------------------------------------------------------------------
    |
    | A chat turn served by a workspace's own key pays no token credits, so
    | the orchestration fee is taken at this rate on what the turn would have
    | been worth (token cost at list price plus tool calls and compute).
    |
    */

    'byok_orchestration_fee_rate' => (float) env('BILLING_BYOK_ORCHESTRATION_FEE_RATE', 0.16),

    /*
    |--------------------------------------------------------------------------
    | Margin Floors
    |--------------------------------------------------------------------------
    |
    | The least a credit may earn, in USD, on each way of buying one, after
    | the card's `payment_fee_rate`; lifetime prices are spread over
    | `lifetime_months`. `MarginFloor` checks every plan, pack and the overage
    | rate, and with `enforce_changes` Super Admin refuses a change that would
    | sell below the floor.
    |
    */

    'margin_floor' => [
        'monthly_usd_per_credit' => (float) env('BILLING_MARGIN_FLOOR_MONTHLY', 0.0062),
        'prepaid_usd_per_credit' => (float) env('BILLING_MARGIN_FLOOR_PREPAID', 0.0054),
        'payment_fee_rate' => (float) env('BILLING_PAYMENT_FEE_RATE', 0.032),
        'lifetime_months' => (int) env('BILLING_MARGIN_LIFETIME_MONTHS', 36),
        'enforce_changes' => (bool) env('BILLING_MARGIN_FLOOR_ENFORCE_CHANGES', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Access by Cost Tier
    |--------------------------------------------------------------------------
    |
    | The cheapest plan (by slug) that may use a model of each `cost_tier`,
    | for models without their own `min_plan_id`. A model's own minimum plan
    | always wins. Keeps the free plan on tier-1 models, whose real cost the
    | free allowance can absorb.
    |
    */

    'model_access' => [
        'min_plan_by_cost_tier' => [
            2 => env('BILLING_MIN_PLAN_COST_TIER_2', 'starter'),
            3 => env('BILLING_MIN_PLAN_COST_TIER_3', 'pro'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Price Fallback
    |--------------------------------------------------------------------------
    |
    | Laravel AI reports how many input tokens a provider read from, or wrote
    | into, its prompt cache. A model with its own cache prices (the
    | `cache_read_per_mtok` / `cache_write_per_mtok` columns, or `cache_read`
    | / `cache_write` in `model_prices` below) is billed at those. One without
    | is billed at its input price times these multipliers: 1.0 charges cached
    | tokens like any other input token, so a missing price never
    | undercharges.
    |
    */

    'cache_price_fallback' => [
        'read' => (float) env('BILLING_CACHE_READ_MULTIPLIER', 1.0),
        'write' => (float) env('BILLING_CACHE_WRITE_MULTIPLIER', 1.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Shadow Billing
    |--------------------------------------------------------------------------
    |
    | Laravel AI 1.x counts cached and reasoning tokens that the 0.x release
    | left out, so the same call can cost more credits than it did before the
    | upgrade. While this is on, `CreditMeter` also prices every call the old
    | way and records the difference to Pulse (`ai_billing_shadow_delta`) so
    | the change can be reviewed. Only the new price is charged.
    |
    */

    'shadow_billing' => (bool) env('BILLING_SHADOW_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Price Enforcement
    |--------------------------------------------------------------------------
    |
    | What happens to a call on the platform's own key when its model price is
    | not verified: `enforce` refuses it, `warn` runs and counts it so you can
    | see what `enforce` would block, and `off` skips the check.
    |
    | Supported: "enforce", "warn", "off"
    |
    */

    'price_enforcement' => env('BILLING_PRICE_ENFORCEMENT', 'warn'),

    /*
    |--------------------------------------------------------------------------
    | Unpriced Model Fallback
    |--------------------------------------------------------------------------
    |
    | How a call on a model with no price is billed. `tier_max` bills it at
    | the most expensive priced model of its cost tier, or at `input` /
    | `output` per million tokens: high on purpose, so a missing price
    | overcharges. `flat` keeps 1 credit per 1,000 tokens.
    |
    */

    'unpriced_fallback' => [
        'mode' => env('BILLING_UNPRICED_FALLBACK', 'tier_max'),
        'input' => (float) env('BILLING_UNPRICED_INPUT_PER_MTOK', 15.0),
        'output' => (float) env('BILLING_UNPRICED_OUTPUT_PER_MTOK', 75.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Prices
    |--------------------------------------------------------------------------
    |
    | Real $ per 1M tokens, keyed by "{provider}:{model}". Prices now live in
    | the `model_prices` table, which wins over this map; this is the fallback
    | for models not in the table yet. The rates are unverified: confirm each
    | against the vendor before relying on it.
    |
    */

    'model_prices' => [
        'openai:gpt-4o' => ['input' => 2.50, 'output' => 10.00],
        'openai:gpt-4o-mini' => ['input' => 0.15, 'output' => 0.60],

        'openai:text-embedding-3-small' => ['input' => 0.02, 'output' => 0.00],
        'openai:text-embedding-3-large' => ['input' => 0.13, 'output' => 0.00],

        'gemini:gemini-embedding-2' => ['input' => 0.15, 'output' => 0.00],

        'anthropic:claude-haiku-4-5-20251001' => ['input' => 1.00, 'output' => 5.00],

        'fireworks:accounts/fireworks/models/llama-v3p1-405b-instruct' => ['input' => 3.00, 'output' => 3.00],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Plan IDs
    |--------------------------------------------------------------------------
    |
    | Read by the `plans` setup dataset when it first creates a plan. They
    | live here because `env()` returns null once the config is cached.
    |
    */

    'stripe_plan_ids' => [
        'STRIPE_PLAN_BUSINESS_MONTHLY_PRICE_ID' => env('STRIPE_PLAN_BUSINESS_MONTHLY_PRICE_ID'),
        'STRIPE_PLAN_BUSINESS_PRODUCT_ID' => env('STRIPE_PLAN_BUSINESS_PRODUCT_ID'),
        'STRIPE_PLAN_BUSINESS_QUARTERLY_PRICE_ID' => env('STRIPE_PLAN_BUSINESS_QUARTERLY_PRICE_ID'),
        'STRIPE_PLAN_BUSINESS_YEARLY_PRICE_ID' => env('STRIPE_PLAN_BUSINESS_YEARLY_PRICE_ID'),
        'STRIPE_PLAN_PRO_LIFETIME_PRICE_ID' => env('STRIPE_PLAN_PRO_LIFETIME_PRICE_ID'),
        'STRIPE_PLAN_PRO_MONTHLY_PRICE_ID' => env('STRIPE_PLAN_PRO_MONTHLY_PRICE_ID'),
        'STRIPE_PLAN_PRO_PRODUCT_ID' => env('STRIPE_PLAN_PRO_PRODUCT_ID'),
        'STRIPE_PLAN_PRO_QUARTERLY_PRICE_ID' => env('STRIPE_PLAN_PRO_QUARTERLY_PRICE_ID'),
        'STRIPE_PLAN_PRO_YEARLY_PRICE_ID' => env('STRIPE_PLAN_PRO_YEARLY_PRICE_ID'),
        'STRIPE_PLAN_STARTER_LIFETIME_PRICE_ID' => env('STRIPE_PLAN_STARTER_LIFETIME_PRICE_ID'),
        'STRIPE_PLAN_STARTER_MONTHLY_PRICE_ID' => env('STRIPE_PLAN_STARTER_MONTHLY_PRICE_ID'),
        'STRIPE_PLAN_STARTER_PRODUCT_ID' => env('STRIPE_PLAN_STARTER_PRODUCT_ID'),
        'STRIPE_PLAN_STARTER_QUARTERLY_PRICE_ID' => env('STRIPE_PLAN_STARTER_QUARTERLY_PRICE_ID'),
        'STRIPE_PLAN_STARTER_YEARLY_PRICE_ID' => env('STRIPE_PLAN_STARTER_YEARLY_PRICE_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Razorpay Plan IDs
    |--------------------------------------------------------------------------
    |
    | The Razorpay Plan behind each paid plan's recurring intervals, seeded by
    | `database/setup/plans.php`. Create each in the Razorpay dashboard with
    | the same amount and currency as the plan's price. A lifetime purchase
    | needs none.
    |
    */

    'razorpay_plan_ids' => [
        'RAZORPAY_PLAN_BUSINESS_MONTHLY_ID' => env('RAZORPAY_PLAN_BUSINESS_MONTHLY_ID'),
        'RAZORPAY_PLAN_BUSINESS_QUARTERLY_ID' => env('RAZORPAY_PLAN_BUSINESS_QUARTERLY_ID'),
        'RAZORPAY_PLAN_BUSINESS_YEARLY_ID' => env('RAZORPAY_PLAN_BUSINESS_YEARLY_ID'),
        'RAZORPAY_PLAN_PRO_MONTHLY_ID' => env('RAZORPAY_PLAN_PRO_MONTHLY_ID'),
        'RAZORPAY_PLAN_PRO_QUARTERLY_ID' => env('RAZORPAY_PLAN_PRO_QUARTERLY_ID'),
        'RAZORPAY_PLAN_PRO_YEARLY_ID' => env('RAZORPAY_PLAN_PRO_YEARLY_ID'),
        'RAZORPAY_PLAN_STARTER_MONTHLY_ID' => env('RAZORPAY_PLAN_STARTER_MONTHLY_ID'),
        'RAZORPAY_PLAN_STARTER_QUARTERLY_ID' => env('RAZORPAY_PLAN_STARTER_QUARTERLY_ID'),
        'RAZORPAY_PLAN_STARTER_YEARLY_ID' => env('RAZORPAY_PLAN_STARTER_YEARLY_ID'),
    ],

];
