<?php

namespace App\Services\Billing\Gateways\Razorpay;

use App\Enums\Billing\PaymentGateway;
use App\Exceptions\Billing\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * A thin client for Razorpay's REST API (https://razorpay.com/docs/api),
 * built on Laravel's HTTP client so tests fake it with `Http::fake()` and no
 * SDK is needed. Every failure surfaces as `PaymentGatewayException` with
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
        return $this->send(fn (PendingRequest $request): Response => $request->post($path, $payload));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function patch(string $path, array $payload = []): array
    {
        return $this->send(fn (PendingRequest $request): Response => $request->patch($path, $payload));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send(fn (PendingRequest $request): Response => $request->get($path, $query));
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
        try {
            $response = $this->request()->get($path, $query);
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException(PaymentGateway::Razorpay, 'Razorpay could not be reached.', null, $exception);
        }

        if (in_array($response->status(), [400, 404], true)) {
            return null;
        }

        return $this->decode($response);
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<string, mixed>
     */
    private function send(callable $call): array
    {
        try {
            $response = $call($this->request());
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException(PaymentGateway::Razorpay, 'Razorpay could not be reached.', null, $exception);
        }

        return $this->decode($response);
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

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('payments.gateways.razorpay.base_url'), '/'))
            ->withBasicAuth(
                (string) config('payments.gateways.razorpay.key_id'),
                (string) config('payments.gateways.razorpay.key_secret'),
            )
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('payments.gateways.razorpay.timeout', 20));
    }
}
