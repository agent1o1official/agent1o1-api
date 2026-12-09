<?php

namespace App\Services\Billing\Gateways\Razorpay;

use App\Enums\Billing\PaymentGateway;
use App\Exceptions\Billing\PaymentGatewayException;
use App\Integrations\Razorpay\RazorpayApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * A thin client for Razorpay's REST API (https://razorpay.com/docs/api),
 * sent through `RazorpayApiClient` so tests fake it with `Http::fake()` and
 * no SDK is needed. Every failure surfaces as `PaymentGatewayException` with
 * Razorpay's own error description.
 */
class RazorpayClient
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(string $path, array $payload = []): array
    {
        return $this->decode($this->call('POST', $path, body: $payload));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function patch(string $path, array $payload = []): array
    {
        return $this->decode($this->call('PATCH', $path, body: $payload));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->decode($this->call('GET', $path, $query));
    }

    /**
     * Like `get()`, but a 400/404 (Razorpay's answer for an unknown id) is
     * null rather than an error.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    public function find(string $path, array $query = []): ?array
    {
        $response = $this->call('GET', $path, $query);

        if (in_array($response->status(), [400, 404], true)) {
            return null;
        }

        return $this->decode($response);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     */
    private function call(string $method, string $path, array $query = [], ?array $body = null): Response
    {
        try {
            return RazorpayApiClient::platform()->send($method, $path, $query, $body);
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException(PaymentGateway::Razorpay, 'Razorpay could not be reached.', null, $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            throw new PaymentGatewayException(
                PaymentGateway::Razorpay,
                (string) ($response->json('error.description') ?? 'Razorpay answered HTTP '.$response->status().'.'),
                $response->status(),
            );
        }

        return (array) $response->json();
    }
}
