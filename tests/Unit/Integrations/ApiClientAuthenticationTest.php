<?php

use Agent1o1\Toolbox\Integrations\GitHub\GitHubClient;
use Agent1o1\Toolbox\Integrations\Monday\MondayClient;
use Agent1o1\Toolbox\Integrations\OAuth\OAuthTokenClient;
use Agent1o1\Toolbox\Integrations\Slack\SlackClient;
use Agent1o1\Toolbox\Integrations\Telegram\TelegramClient;
use App\Integrations\AiProviders\AiProviderClient;
use App\Integrations\E2B\E2BSandboxClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(['ok' => true])]);
});

it('sends an AI provider\'s key the way that provider takes it', function (string $auth, Closure $sentKey) {
    AiProviderClient::using($auth, 'sk-key', 'The provider')->send('GET', 'https://models.example.test/v1/models');

    Http::assertSent(fn (Request $request): bool => $sentKey($request));
})->with([
    'bearer' => ['bearer', fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer sk-key')],
    'anthropic' => ['anthropic', fn (Request $request): bool => $request->hasHeader('x-api-key', 'sk-key') && $request->hasHeader('anthropic-version', '2023-06-01') && ! $request->hasHeader('Authorization')],
    'gemini' => ['gemini', fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'sk-key') && ! str_contains($request->url(), 'sk-key')],
    'azure' => ['api-key', fn (Request $request): bool => $request->hasHeader('api-key', 'sk-key')],
    'query' => ['query', fn (Request $request): bool => str_contains($request->url(), 'key=sk-key') && ! $request->hasHeader('Authorization')],
    'none' => ['none', fn (Request $request): bool => ! $request->hasHeader('Authorization') && ! str_contains($request->url(), 'sk-key')],
]);

it('sends no key at all to an AI provider when there is none', function () {
    AiProviderClient::using('bearer', null, 'Ollama')->send('GET', 'http://ollama.test/api/tags');

    Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Authorization'));
});

it('asks GitHub anonymously without a token, and as the account with one', function () {
    GitHubClient::withToken('')->get('/repos/acme/skills');
    GitHubClient::withToken('gho_token')->get('/repos/acme/private');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/acme/skills') && ! $request->hasHeader('Authorization'));
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/acme/private') && $request->hasHeader('Authorization', 'Bearer gho_token'));
});

it('calls Slack without a token for a public method, and with one otherwise', function () {
    SlackClient::withToken('')->method('oauth.v2.access');
    SlackClient::withToken('xoxb-test')->method('auth.test');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'oauth.v2.access') && ! $request->hasHeader('Authorization'));
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'auth.test') && $request->hasHeader('Authorization', 'Bearer xoxb-test'));
});

it('sends an E2B sandbox its access token only when it has one', function () {
    E2BSandboxClient::withToken('envd-token')->send('GET', 'https://49983-sbx1.e2b.test/files');
    E2BSandboxClient::withToken('')->send('GET', 'https://49983-sbx2.e2b.test/files');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'sbx1') && $request->hasHeader('X-Access-Token', 'envd-token'));
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'sbx2') && ! $request->hasHeader('X-Access-Token'));
});

it('sends an OAuth app\'s credentials as basic auth only when asked to', function () {
    OAuthTokenClient::withToken('', ['basic_username' => 'client-id', 'basic_password' => 'client-secret'])->send('POST', 'https://auth.example.test/token', body: ['grant_type' => 'client_credentials']);
    OAuthTokenClient::withToken('')->send('POST', 'https://other.example.test/token', body: ['grant_type' => 'client_credentials', 'client_id' => 'id']);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'auth.example.test') && $request->hasHeader('Authorization', 'Basic '.base64_encode('client-id:client-secret')));
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'other.example.test') && ! $request->hasHeader('Authorization') && $request['client_id'] === 'id');
});

it('sends monday.com its token bare, with the pinned API version', function () {
    MondayClient::withToken('monday-token')->query('{ me { id } }');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'monday-token') && $request->hasHeader('API-Version', MondayClient::API_VERSION));
});

it('puts the Telegram bot token in the path, not a header', function () {
    TelegramClient::withToken('123:abc')->method('getMe');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bot123:abc/getMe' && ! $request->hasHeader('Authorization'));
});
