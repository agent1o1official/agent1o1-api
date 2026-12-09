<?php

use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use Agent1o1\Toolbox\Http\Retries\RetryPolicy;
use Agent1o1\Toolbox\Tests\Http\Fixtures\RetryingClient;
use Agent1o1\Toolbox\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

uses(TestCase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Sleep::fake();
});

afterEach(fn () => RetryingClient::$policy = null);

it('does not retry when told not to', function () {
    RetryingClient::$policy = RetryPolicy::none();
    Http::fakeSequence()->push([], 503)->push(['ok' => true]);

    expect(fn () => RetryingClient::withToken('t')->get('/me'))->toThrow(ApiRequestFailed::class);
    Http::assertSentCount(1);
});

it('retries by the policy one copy of a client is given, instead of its own', function () {
    Http::fakeSequence()->push([], 503)->push(['ok' => true]);

    expect(fn () => RetryingClient::withToken('t')->withRetries(RetryPolicy::none())->get('/me'))->toThrow(ApiRequestFailed::class);
    Http::assertSentCount(1);
});

it('retries by default a read the API could not serve', function () {
    Http::fakeSequence()->push([], 503)->push(['ok' => true]);

    expect(RetryingClient::withToken('t')->get('/me'))->toBe(['ok' => true]);
    Http::assertSentCount(2);
});

it('retries by default a read that could not connect', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        return ++$attempts === 1 ? throw new ConnectionException('reset') : Http::response(['ok' => true]);
    });

    expect(RetryingClient::withToken('t')->get('/me'))->toBe(['ok' => true])->and($attempts)->toBe(2);
});

it('retries by default a rate-limited write, which the API refused before doing anything', function () {
    Http::fakeSequence()->push([], 429, ['Retry-After' => '1'])->push(['id' => 7]);

    expect(RetryingClient::withToken('t')->post('/items', ['a' => 1]))->toBe(['id' => 7]);
    Http::assertSentCount(2);
});

it('does not retry by default a write the API could not serve, which may have arrived', function () {
    Http::fakeSequence()->push([], 503)->push(['id' => 7]);

    expect(fn () => RetryingClient::withToken('t')->post('/items', ['a' => 1]))->toThrow(ApiRequestFailed::class);
    Http::assertSentCount(1);
});

it('does not retry by default a write whose connection failed, which may have arrived', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;

        throw new ConnectionException('timed out');
    });

    expect(fn () => RetryingClient::withToken('t')->post('/items', ['a' => 1]))->toThrow(ApiUnreachable::class)
        ->and($attempts)->toBe(1);
});

it('does not wait by default for a rate limit that asks for too long', function () {
    Http::fakeSequence()->push([], 429, ['Retry-After' => '60'])->push(['ok' => true]);

    expect(fn () => RetryingClient::withToken('t')->get('/me'))->toThrow(ApiRequestFailed::class);
    Http::assertSentCount(1);
});

it('retries a request that could not connect', function () {
    RetryingClient::$policy = RetryPolicy::connectionFailures(times: 2);
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        return ++$attempts === 1 ? throw new ConnectionException('reset') : Http::response(['ok' => true]);
    });

    expect(RetryingClient::withToken('t')->get('/me'))->toBe(['ok' => true])->and($attempts)->toBe(2);
});

it('gives up on a connection after its attempts', function () {
    RetryingClient::$policy = RetryPolicy::connectionFailures(times: 2);
    Http::fake(fn () => throw new ConnectionException('reset'));

    expect(fn () => RetryingClient::withToken('t')->get('/me'))->toThrow(ApiUnreachable::class);
});

it('retries a rate-limited read that asks for a short wait', function () {
    RetryingClient::$policy = RetryPolicy::rateLimits(times: 2, maxRetryAfterSeconds: 5);
    Http::fakeSequence()->push([], 429, ['Retry-After' => '2'])->push(['ok' => true]);

    expect(RetryingClient::withToken('t')->get('/me'))->toBe(['ok' => true]);
    Http::assertSentCount(2);
});

it('does not retry a write, or a read that asks for too long a wait', function () {
    RetryingClient::$policy = RetryPolicy::rateLimits(times: 2, maxRetryAfterSeconds: 5);
    Http::fakeSequence()->push([], 429, ['Retry-After' => '1'])->push([], 429, ['Retry-After' => '60']);

    expect(fn () => RetryingClient::withToken('t')->post('/items', ['a' => 1]))->toThrow(ApiRequestFailed::class)
        ->and(fn () => RetryingClient::withToken('t')->get('/me'))->toThrow(ApiRequestFailed::class);
    Http::assertSentCount(2);
});
