<?php

use Agent1o1\Toolbox\Http\ApiCredentials;
use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Http\Exceptions\ApiRateLimited;
use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use Agent1o1\Toolbox\Http\Exceptions\ResponseTooLarge;
use Agent1o1\Toolbox\Tests\Http\Fixtures\ExampleClient;
use Agent1o1\Toolbox\Tests\Http\Fixtures\FormClient;
use Agent1o1\Toolbox\Tests\Http\Fixtures\KeyInQueryClient;
use Agent1o1\Toolbox\Tests\Http\Fixtures\WordedClient;
use Agent1o1\Toolbox\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(TestCase::class);

beforeEach(fn () => Http::preventStrayRequests());

it('sends JSON with a bearer token to the base URL and drops empty query values', function () {
    Http::fake(['api.example.test/*' => Http::response(['id' => 7])]);

    $result = ExampleClient::withToken('secret')->post('/tasks', ['name' => 'Ship it'], ['expand' => 'owner', 'skip' => null]);

    expect($result)->toBe(['id' => 7]);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.example.test/v1/tasks?expand=owner'
        && $request->hasHeader('Authorization', 'Bearer secret')
        && $request->hasHeader('Accept', 'application/json')
        && $request->data() === ['name' => 'Ship it']);
});

it('sends no body and no content type when there is no body', function () {
    Http::fake(['*' => Http::response([])]);

    ExampleClient::withToken('secret')->get('/me');

    Http::assertSent(fn (Request $request): bool => $request->body() === '' && ! $request->hasHeader('Content-Type'));
});

it('words an API error with its message and the hint for its status', function () {
    Http::fake(['*' => Http::response(['errors' => [['message' => 'Search is for paid plans']]], 402)]);

    expect(fn () => ExampleClient::withToken('secret')->get('/search'))
        ->toThrow(ApiRequestFailed::class, 'Example error: Search is for paid plans. This needs a paid plan.');
});

it('falls back to the HTTP status when the API gives no message', function () {
    Http::fake(['*' => Http::response('', 500)]);

    expect(fn () => ExampleClient::withToken('secret')->get('/me'))->toThrow(ApiRequestFailed::class, 'Example error: HTTP 500.');
});

it('says how long a rate-limited request should wait', function () {
    Http::fake(['*' => Http::response([], 429, ['Retry-After' => '12'])]);

    try {
        ExampleClient::withToken('secret')->get('/me');
        $exception = null;
    } catch (ApiRateLimited $e) {
        $exception = $e;
    }

    expect($exception?->retryAfter)->toBe(12)
        ->and($exception?->status())->toBe(429);
});

it('throws a connection exception when the API cannot be reached', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));

    expect(fn () => ExampleClient::withToken('secret')->get('/me'))->toThrow(ApiUnreachable::class, 'cURL error 28');
});

it('returns the response without throwing from send()', function () {
    Http::fake(['*' => Http::response(['error' => 'nope'], 401)]);

    expect(ExampleClient::withToken('secret')->send('GET', '/me')->status())->toBe(401);
});

it('follows cursors until the limit, asking for no more than it needs', function () {
    Http::fake([
        '*cursor=c2*' => Http::response(['data' => [['id' => 3], ['id' => 4]], 'meta' => ['next' => 'c3']]),
        '*' => Http::response(['data' => [['id' => 1], ['id' => 2]], 'meta' => ['next' => 'c2']]),
    ]);

    $items = ExampleClient::withToken('secret')->paginate('/items', ['status' => 'open'], limit: 3);

    expect(array_column($items, 'id'))->toBe([1, 2, 3]);
    Http::assertSentInOrder([
        fn (Request $request): bool => $request->url() === 'https://api.example.test/v1/items?status=open&limit=2',
        fn (Request $request): bool => $request->url() === 'https://api.example.test/v1/items?status=open&limit=1&cursor=c2',
    ]);
});

it('reads the base URL from the stored fields and sends form bodies with basic auth', function () {
    Http::fake(['*' => Http::response(['ok' => true])]);

    FormClient::for(new ApiCredentials('token', ['region' => 'eu']))->post('/messages', ['to' => '+1555']);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://eu.form.test/messages'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('account:token'))
        && $request->isForm()
        && $request['to'] === '+1555');
});

it('treats an error reported with HTTP 200 as a failure', function () {
    Http::fake(['*' => Http::response(['ok' => false, 'error' => 'channel_not_found'])]);

    expect(fn () => FormClient::withToken('token')->post('/messages', ['to' => 'x']))
        ->toThrow(ApiRequestFailed::class, 'Form error: channel_not_found.');
});

it('puts a query-parameter key on every request and joins paths without doubled slashes', function () {
    Http::fake(['*' => Http::response([])]);

    KeyInQueryClient::withToken('k1')->get('/search', ['q' => 'acme']);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://keyed.test/search?q=acme&key=k1');
});

it('downloads a file and refuses one over the size limit', function () {
    Http::fake(['*' => Http::response('%PDF-1.7 hello', 200, ['Content-Type' => 'application/pdf; charset=binary'])]);

    $file = ExampleClient::withToken('secret')->download('/files/1');

    expect($file->content)->toBe('%PDF-1.7 hello')->and($file->mimeType)->toBe('application/pdf')
        ->and(fn () => ExampleClient::withToken('secret')->download('/files/1', maxBytes: 4))->toThrow(ResponseTooLarge::class);
    Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Accept'));
});

it('names the endpoint in its own error sentence and words a failed connection its own way', function () {
    Http::fake(['worded.test/v2/broken' => Http::response(['error' => ['message' => 'quotaExceeded']], 403), 'worded.test/v2/down' => fn () => throw new ConnectionException('cURL error 7')]);

    $client = WordedClient::withToken('secret');

    expect(fn () => $client->get('/broken'))->toThrow(ApiRequestFailed::class, 'Worded [/broken] said quotaExceeded')
        ->and(fn () => $client->get('/down'))->toThrow(ApiUnreachable::class, 'Worded is down.');
});

it('sends an empty body as the client encodes it, and files for one request', function () {
    Http::fake(['*' => Http::response([])]);

    $client = WordedClient::withToken('secret');
    $client->post('/runs', []);
    $client->withBodyFormat(BodyFormat::Multipart)->post('/uploads', [['name' => 'file', 'contents' => 'hello', 'filename' => 'a.txt']]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://worded.test/v2/runs' && $request->body() === '{}');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://worded.test/v2/uploads' && $request->isMultipart() && str_contains($request->body(), 'filename="a.txt"'));
});

it('returns GraphQL data and fails on errors sent with HTTP 200', function () {
    Http::fakeSequence()
        ->push(['data' => ['viewer' => ['name' => 'Ada']]])
        ->push(['errors' => [['message' => 'Not allowed']]]);

    $client = ExampleClient::withToken('secret');

    expect($client->graphql('{ viewer { name } }', path: '/graphql'))->toBe(['viewer' => ['name' => 'Ada']])
        ->and(fn () => $client->graphql('{ secret }', path: '/graphql'))->toThrow(ApiRequestFailed::class);
});

it('sends several GETs at once, authenticated and keyed as given', function () {
    Http::fake([
        'api.example.test/v1/tasks/1' => Http::response(['id' => 1]),
        'api.example.test/v1/tasks/2' => Http::response(['id' => 2]),
    ]);

    $responses = ExampleClient::withToken('secret')->getMany(['first' => '/tasks/1', 'second' => '/tasks/2']);

    expect($responses['first']->json('id'))->toBe(1)
        ->and($responses['second']->json('id'))->toBe(2);
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer secret')
        && $request->hasHeader('Accept', 'application/json'));
});
