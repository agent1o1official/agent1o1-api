<?php

use App\Services\SuperAdmin\System\Checks\HealthCheck;
use App\Services\SuperAdmin\System\Checks\ReverbCheck;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'broadcasting.default' => 'reverb',
        'reverb.servers.reverb.health_url' => 'http://reverb.internal:8000/up',
    ]);
});

it('skips the check when broadcasting does not use Reverb', function () {
    config(['broadcasting.default' => 'null']);
    Http::fake();

    expect(app(ReverbCheck::class)->run()['status'])->toBe(HealthCheck::SKIPPED);
    Http::assertNothingSent();
});

it('is healthy when Reverb answers its internal up endpoint', function () {
    Http::fake(['reverb.internal:8000/up' => Http::response(['health' => 'OK'])]);

    $result = app(ReverbCheck::class)->run();

    expect($result['status'])->toBe(HealthCheck::HEALTHY)
        ->and($result['details'])->toMatchArray(['url' => 'http://reverb.internal:8000/up', 'status' => 200]);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET' && $request->url() === 'http://reverb.internal:8000/up');
});

it('is down when Reverb answers with an error', function () {
    Http::fake(['reverb.internal:8000/up' => Http::response('Bad gateway', 502)]);

    $result = app(ReverbCheck::class)->run();

    expect($result['status'])->toBe(HealthCheck::DOWN)
        ->and($result['details']['status'])->toBe(502);
});

it('is down when Reverb cannot be reached', function () {
    Http::fake(['reverb.internal:8000/up' => Http::failedConnection('Connection refused')]);

    $result = app(ReverbCheck::class)->run();

    expect($result['status'])->toBe(HealthCheck::DOWN)
        ->and($result['details']['error'])->toContain('Connection refused');
});
