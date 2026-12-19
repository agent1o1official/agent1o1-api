<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daily Rollup
    |--------------------------------------------------------------------------
    |
    | Settings for the analysis, forecasting and recommendation layer the
    | Super Admin reads (`App\Services\Intelligence`). `intelligence:rollup`
    | rebuilds this many of the latest days each hour; backfill with
    | `--days=`.
    |
    */

    'rollup_days' => (int) env('INTELLIGENCE_ROLLUP_DAYS', 2),

    /*
    |--------------------------------------------------------------------------
    | Abuse Score
    |--------------------------------------------------------------------------
    |
    | `free_spend_usd` is the provider cost over three days, without paying,
    | that starts to count towards a workspace's abuse score.
    |
    */

    'abuse' => [
        'free_spend_usd' => (float) env('INTELLIGENCE_ABUSE_FREE_SPEND_USD', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Recommendations
    |--------------------------------------------------------------------------
    |
    | The thresholds the rules use: `thin_margin_percent` for a plan or
    | model's gross margin, `failure_rate` for a route's share of failed
    | calls, `cache_hit_rate` for a heavy model's prompt cache,
    | `internal_feature_usd` for a week's premium spend on an internal
    | feature, and `loss_workspace_usd` for a workspace's 30-day loss.
    |
    */

    'recommendations' => [
        'thin_margin_percent' => (float) env('INTELLIGENCE_THIN_MARGIN_PERCENT', 20),
        'failure_rate' => (float) env('INTELLIGENCE_FAILURE_RATE', 0.05),
        'cache_hit_rate' => (float) env('INTELLIGENCE_CACHE_HIT_RATE', 0.1),
        'internal_feature_usd' => (float) env('INTELLIGENCE_INTERNAL_FEATURE_USD', 20),
        'loss_workspace_usd' => (float) env('INTELLIGENCE_LOSS_WORKSPACE_USD', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Analyst
    |--------------------------------------------------------------------------
    |
    | The model the admin analyst runs on (a catalog slug, or null for the
    | workspace-free default provider) and how many tool calls one question
    | may make.
    |
    */

    'analyst' => [
        'model' => env('INTELLIGENCE_ANALYST_MODEL'),
        'max_steps' => (int) env('INTELLIGENCE_ANALYST_MAX_STEPS', 8),
    ],

    /*
    |--------------------------------------------------------------------------
    | Weekly Briefing
    |--------------------------------------------------------------------------
    |
    | Whether the weekly briefing is sent, and who gets it. Recipients default
    | to the Super Admin alert recipients.
    |
    */

    'briefing' => [
        'enabled' => (bool) env('INTELLIGENCE_BRIEFING_ENABLED', true),
        'recipients' => array_values(array_filter(array_map('trim', explode(',', (string) env('INTELLIGENCE_BRIEFING_EMAILS', ''))))),
    ],

];
