<?php

use Agent1o1\Toolbox\Http\Events\ApiCallFinished;
use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use Agent1o1\Toolbox\Http\Retries\RetryPolicy;
use Agent1o1\Toolbox\Tests\Http\Fixtures\ExampleClient;
use Agent1o1\Toolbox\Tests\Http\Fixtures\KeyInQueryClient;
use Agent1o1\Toolbox\Tests\Http\Fixtures\RetryingClient;
use Agent1o1\Toolbox\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

uses(TestCase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Event::fake([ApiCallFinished::class]);
});

afterEach(fn () => RetryingClient::$policy = null);

it('reports each call with its client, method, host and status', function () {
    Http::fake(['*' => Http::response(['ok' => true])]);

    ExampleClient::withToken('t')->post('/items', ['a' => 1]);

    Event::assertDispatched(ApiCallFinished::class, fn (ApiCallFinished $call): bool => $call->clientClass === ExampleClient::class
        && $call->client === 'Example'
        && $call->method === 'POST'
        && $call->host === 'api.example.test'
        && $call->status === 200
        && ! $call->failed
        && $call->milliseconds >= 0);
});

it('reports a call the API refused as failed, and a rate limit as one', function () {
    RetryingClient::$policy = RetryPolicy::none();
    Http::fake(['*' => Http::response([], 429)]);

    expect(fn () => RetryingClient::withToken('t')->get('/me'))->toThrow(ApiRequestFailed::class);

    Event::assertDispatched(ApiCallFinished::class, fn (ApiCallFinished $call): bool => $call->failed && $call->rateLimited() && ! $call->unreachable());
});

it('reports a call that could not connect as unreachable', function () {
    RetryingClient::$policy = RetryPolicy::none();
    Http::fake(fn () => throw new ConnectionException('refused'));

    expect(fn () => RetryingClient::withToken('t')->get('/me'))->toThrow(ApiUnreachable::class);

    Event::assertDispatched(ApiCallFinished::class, fn (ApiCallFinished $call): bool => $call->failed && $call->unreachable() && $call->status === null);
});

it('reports each read sent together', function () {
    Http::fake(['*' => Http::response(['ok' => true])]);

    ExampleClient::withToken('t')->getMany(['a' => '/a', 'b' => '/b']);

    Event::assertDispatchedTimes(ApiCallFinished::class, 2);
});

it('keeps a key sent in the URL out of what it reports', function () {
    Http::fake(['*' => Http::response(['ok' => true])]);

    KeyInQueryClient::withToken('secret-key')->get('/search', ['q' => 'x']);

    Event::assertDispatched(ApiCallFinished::class, fn (ApiCallFinished $call): bool => ! str_contains(serialize($call), 'secret-key'));
});
