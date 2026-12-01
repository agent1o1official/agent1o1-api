<?php

/**
 * Each gateway's webhook is only as trustworthy as its signature check, so
 * the endpoint must refuse to run without a signing secret outside
 * local/testing, otherwise anyone could forge billing events.
 */
function stripePayload(): string
{
    return json_encode(['id' => 'evt_signature_test', 'type' => 'ping.test']);
}

function stripeSignature(string $payload, string $secret, ?int $timestamp = null): string
{
    $timestamp ??= time();

    return "t={$timestamp},v1=".hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
}

function razorpayPayload(): string
{
    return json_encode(['entity' => 'event', 'event' => 'payment.authorized', 'payload' => []]);
}

it('refuses to serve the stripe webhook in production without a signing secret', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['payments.gateways.stripe.webhook.secret' => null]);

    $this->call('POST', '/api/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], stripePayload())
        ->assertStatus(503);
});

it('rejects a forged or unsigned stripe event when a secret is configured', function (string $kind) {
    app()->detectEnvironment(fn () => 'production');
    config(['payments.gateways.stripe.webhook.secret' => 'whsec_test']);

    $server = ['CONTENT_TYPE' => 'application/json'];

    if ($kind === 'wrong secret') {
        $server['HTTP_STRIPE_SIGNATURE'] = stripeSignature(stripePayload(), 'whsec_other');
    }

    $this->call('POST', '/api/stripe/webhook', [], [], [], $server, stripePayload())
        ->assertForbidden();
})->with([
    'no signature' => ['no signature'],
    'wrong secret' => ['wrong secret'],
]);

it('accepts a stripe event signed with the configured secret', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['payments.gateways.stripe.webhook.secret' => 'whsec_test']);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => stripeSignature(stripePayload(), 'whsec_test'),
    ], stripePayload())->assertOk();
});

it('refuses to serve the razorpay webhook in production without a signing secret', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['payments.gateways.razorpay.webhook_secret' => null]);

    $this->call('POST', '/api/razorpay/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], razorpayPayload())
        ->assertStatus(503);
});

it('rejects a razorpay event signed with the wrong secret', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['payments.gateways.razorpay.webhook_secret' => 'rzp_webhook_secret']);

    $this->call('POST', '/api/razorpay/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', razorpayPayload(), 'not_the_secret'),
    ], razorpayPayload())->assertForbidden();
});

it('accepts a razorpay event signed with the configured secret', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['payments.gateways.razorpay.webhook_secret' => 'rzp_webhook_secret']);

    $this->call('POST', '/api/razorpay/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', razorpayPayload(), 'rzp_webhook_secret'),
        'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_rzp_signature',
    ], razorpayPayload())->assertOk();
});

/**
 * Switching a gateway off stops new purchases, never the bookkeeping for
 * customers already paying through it.
 */
it('still processes webhooks for a gateway switched off for new payments', function () {
    app()->detectEnvironment(fn () => 'production');
    config([
        'payments.gateways.stripe.enabled' => false,
        'payments.gateways.stripe.webhook.secret' => 'whsec_test',
    ]);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => stripeSignature(stripePayload(), 'whsec_test'),
    ], stripePayload())->assertOk();
});
