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

    /*
    |--------------------------------------------------------------------------
    | Currency Locale
    |--------------------------------------------------------------------------
    |
    | The locale prices are formatted in when they are shown to customers.
    |
    */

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
    | A gateway is only offered when it is `enabled` and its keys are set.
    | Turning one off stops new payments only: customers already paying
    | through it keep their webhooks, invoices and access while its keys are
    | present.
    |
    | Razorpay requires a finite `total_count` of billing cycles per
    | subscription; at the end the customer renews through checkout. Its
    | `checkout` values are shown in Razorpay's checkout modal.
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

            'total_count' => [
                'monthly' => (int) env('RAZORPAY_TOTAL_COUNT_MONTHLY', 120),
                'quarterly' => (int) env('RAZORPAY_TOTAL_COUNT_QUARTERLY', 40),
                'yearly' => (int) env('RAZORPAY_TOTAL_COUNT_YEARLY', 10),
            ],

            'checkout' => [
                'name' => env('RAZORPAY_CHECKOUT_NAME', env('APP_NAME', 'Agent1o1')),
                'theme_color' => env('RAZORPAY_CHECKOUT_THEME_COLOR'),
            ],
        ],

    ],

];
