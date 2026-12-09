<?php

namespace App\Integrations\Razorpay;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;

/**
 * Razorpay's REST API, as the platform's own account: basic auth with the
 * configured key id and secret, at the configured host and timeout. The
 * billing gateway reads Razorpay's errors itself.
 */
class RazorpayApiClient extends ApiClient
{
    public static function platform(): static
    {
        return static::withToken((string) config('payments.gateways.razorpay.key_secret'), [
            'key_id' => (string) config('payments.gateways.razorpay.key_id'),
        ]);
    }

    public function name(): string
    {
        return 'Razorpay';
    }

    protected function baseUrl(): string
    {
        return rtrim((string) config('payments.gateways.razorpay.base_url'), '/');
    }

    protected function authentication(): Authentication
    {
        return Authentication::basic($this->credentials->value('key_id'), $this->credentials->token);
    }

    protected function timeout(): int
    {
        return (int) config('payments.gateways.razorpay.timeout', 20);
    }
}
