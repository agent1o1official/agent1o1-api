<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | Every price in the catalogue (`plans.price_*`, credit packs, overage) is
    | an integer amount in this currency's minor unit, and every gateway
    | charges in it, so a plan costs the same whichever gateway the customer
    | picks. Razorpay only charges a non-INR currency once International
    | Payments is enabled on the Razorpay account.
    |
    */

    'currency' => strtolower((string) env('BILLING_CURRENCY', 'usd')),

    'currency_locale' => env('BILLING_CURRENCY_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Default Gateway
    |--------------------------------------------------------------------------
    |
    | Pre-selected when more than one gateway is available and the customer
    | has not picked one. Ignored when it names a gateway that is off.
    |
    */

    'default_gateway' => env('BILLING_DEFAULT_GATEWAY', 'stripe'),

    /*
    |--------------------------------------------------------------------------
    | Gateways
    |--------------------------------------------------------------------------
    |
    | `enabled` controls whether a gateway takes *new* payments. A gateway is
    | only offered when it is enabled AND its keys are set, so a half
    | configured one never reaches a customer.
    |
    | Turning a gateway off never strands the customers already paying
    | through it: their webhooks, cancellations, invoices and entitlement
    | keep working for as long as its keys are present. With every gateway
    | off, plans stay visible but cannot be bought (`payments_unavailable`).
    |
    */

    'gateways' => [

        'stripe' => [
            'enabled' => (bool) env('STRIPE_ENABLED', true),
            'key' => env('STRIPE_KEY'),
            'secret' => env('STRIPE_SECRET'),
            'api_version' => env('STRIPE_API_VERSION'),
            'webhook' => [
                'secret' => env('STRIPE_WEBHOOK_SECRET'),
                'tolerance' => (int) env('STRIPE_WEBHOOK_TOLERANCE', 300),
            ],
        ],

        'razorpay' => [
            'enabled' => (bool) env('RAZORPAY_ENABLED', false),
            'key_id' => env('RAZORPAY_KEY_ID'),
            'key_secret' => env('RAZORPAY_KEY_SECRET'),
            'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
            'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
            'timeout' => (int) env('RAZORPAY_TIMEOUT', 20),

            // How many billing cycles a Razorpay subscription is created
            // for. Razorpay requires a finite count; at the end the
            // subscription completes and the customer renews through checkout.
            'total_count' => [
                'monthly' => (int) env('RAZORPAY_TOTAL_COUNT_MONTHLY', 120),
                'quarterly' => (int) env('RAZORPAY_TOTAL_COUNT_QUARTERLY', 40),
                'yearly' => (int) env('RAZORPAY_TOTAL_COUNT_YEARLY', 10),
            ],

            // Shown in Razorpay's checkout modal.
            'checkout' => [
                'name' => env('RAZORPAY_CHECKOUT_NAME', env('APP_NAME', 'Agent1o1')),
                'theme_color' => env('RAZORPAY_CHECKOUT_THEME_COLOR'),
            ],
        ],

    ],

];
