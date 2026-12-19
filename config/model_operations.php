<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Usage Rollup
    |--------------------------------------------------------------------------
    |
    | `model-usage:rollup` rebuilds the per-day, per-workspace, per-model
    | usage table for this many of the latest days, since a call's usage can
    | land after the day it was created. Older days are left as they were;
    | backfill with `--days=31`.
    |
    */

    'rollup_days' => (int) env('MODEL_USAGE_ROLLUP_DAYS', 2),

    /*
    |--------------------------------------------------------------------------
    | Platform Spend Budget
    |--------------------------------------------------------------------------
    |
    | The spend guard alerts and never blocks paying customers. Amounts are US
    | dollars of provider cost; calls on a workspace's own key are not
    | counted. `daily_usd` is the budget for the whole platform for one day:
    | you are warned at `warn_ratio` of it and again when it is passed. Null
    | switches it off.
    |
    */

    'budget' => [
        'daily_usd' => env('MODEL_DAILY_BUDGET_USD') === null ? null : (float) env('MODEL_DAILY_BUDGET_USD'),
        'warn_ratio' => (float) env('MODEL_BUDGET_WARN_RATIO', 0.8),
    ],

    /*
    |--------------------------------------------------------------------------
    | Workspace Spend Limits
    |--------------------------------------------------------------------------
    |
    | `daily_usd` and `hourly_usd` are the most one workspace should cost in a
    | day or a rolling hour. `spike_factor` flags spend that many times the
    | 7-day daily average once past `spike_min_usd`; `margin_cost_ratio` flags
    | a paying workspace whose cost reaches that share of what it paid once
    | past `margin_min_usd`. `auto_throttle` pauses a free or trial workspace
    | that spikes until the end of the day.
    |
    */

    'workspace' => [
        'daily_usd' => env('MODEL_WORKSPACE_DAILY_USD') === null ? null : (float) env('MODEL_WORKSPACE_DAILY_USD'),
        'spike_factor' => (float) env('MODEL_WORKSPACE_SPIKE_FACTOR', 5),
        'spike_min_usd' => (float) env('MODEL_WORKSPACE_SPIKE_MIN_USD', 5),
        'auto_throttle' => (bool) env('MODEL_WORKSPACE_AUTO_THROTTLE', true),
        'hourly_usd' => env('MODEL_WORKSPACE_HOURLY_USD') === null ? null : (float) env('MODEL_WORKSPACE_HOURLY_USD'),
        'margin_cost_ratio' => env('MODEL_WORKSPACE_MARGIN_RATIO') === null ? 0.8 : (float) env('MODEL_WORKSPACE_MARGIN_RATIO'),
        'margin_min_usd' => (float) env('MODEL_WORKSPACE_MARGIN_MIN_USD', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Call Ledger
    |--------------------------------------------------------------------------
    |
    | Every request sent to an AI provider is written to `ai_call_events` with
    | what it cost the platform (see `AiCallRecorder`). It is the source for
    | the unit-economics reports, the real-dollar cost caps and the forecasts.
    | `ai-calls:prune` deletes rows older than `retention_days`: the daily
    | facts (`fact_usage_daily`) keep the history after that.
    |
    */

    'call_ledger' => [
        'enabled' => (bool) env('AI_CALL_LEDGER_ENABLED', true),
        'retention_days' => (int) env('AI_CALL_LEDGER_RETENTION_DAYS', 180),
    ],

    /*
    |--------------------------------------------------------------------------
    | Price Sync
    |--------------------------------------------------------------------------
    |
    | `model-prices:sync` reads a public list of model prices (OpenRouter's by
    | default) to fill in missing, demo and unverified prices as `unverified`,
    | and to raise `model_price_drift` when a verified price no longer matches
    | the list. It never changes a verified price.
    |
    */

    'price_sync' => [
        'enabled' => (bool) env('MODEL_PRICE_SYNC_ENABLED', true),
        'feed_url' => env('MODEL_PRICE_SYNC_FEED_URL', 'https://openrouter.ai/api/v1/models'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Provider SLOs
    |--------------------------------------------------------------------------
    |
    | What a healthy provider route looks like over the last hour, for the
    | live operations board and the recommendation that a route be moved down:
    | the share of calls that succeed, and the 95th percentile latency.
    |
    */

    'slo' => [
        'success_rate' => (float) env('MODEL_SLO_SUCCESS_RATE', 0.99),
        'p95_latency_ms' => (int) env('MODEL_SLO_P95_LATENCY_MS', 20000),
    ],

];
