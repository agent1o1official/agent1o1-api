<?php

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Integrations\Monday\MondayClient;
use Agent1o1\Toolbox\Integrations\Pipedrive\PipedriveClient;
use Agent1o1\Toolbox\Integrations\Slack\SlackClient;
use Agent1o1\Toolbox\Integrations\Telegram\TelegramClient;
use Agent1o1\Toolbox\Integrations\ZohoBooks\ZohoBooksClient;
use Agent1o1\Toolbox\Integrations\ZohoCampaigns\ZohoCampaignsClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(fn () => Http::preventStrayRequests());

/**
 * The APIs that answer a failure with HTTP 200 and say so in the body.
 *
 * @return array<string, array{Closure(): ApiClient, array<string, mixed>, array<string, mixed>, string}>
 */
dataset('failures in the body', fn (): array => [
    'Slack' => [
        fn () => SlackClient::withToken('xoxb-test'),
        ['ok' => false, 'error' => 'channel_not_found'],
        ['ok' => true],
        'Slack API error [conversations.info]: channel_not_found',
    ],
    'Telegram' => [
        fn () => TelegramClient::withToken('123:abc'),
        ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'],
        ['ok' => true, 'result' => []],
        'Telegram error 403: Forbidden: bot was blocked by the user.',
    ],
    'Pipedrive' => [
        fn () => PipedriveClient::withToken('pd-token'),
        ['success' => false, 'error' => 'Deal not found', 'error_info' => 'Check the deal id.'],
        ['success' => true, 'data' => []],
        'Pipedrive error: Deal not found. Check the deal id.',
    ],
    'monday.com' => [
        fn () => MondayClient::withToken('monday-token'),
        ['errors' => [['message' => 'Item not found', 'extensions' => ['code' => 'InvalidItemIdException']]]],
        ['data' => []],
        'monday.com error: Item not found (InvalidItemIdException).',
    ],
    'Zoho Books' => [
        fn () => ZohoBooksClient::withToken('zoho-token', ['base' => 'https://www.zohoapis.com/books/v3']),
        ['code' => 1002, 'message' => 'Invoice does not exist'],
        ['code' => 0, 'invoice' => []],
        'Zoho Books error: Invoice does not exist (1002).',
    ],
    'Zoho Campaigns' => [
        fn () => ZohoCampaignsClient::withToken('zoho-token', ['base' => 'https://campaigns.zoho.com/api/v1.1']),
        ['status' => 'error', 'code' => '2502', 'message' => 'Invalid list key'],
        ['status' => 'success'],
        'Zoho Campaigns error: Invalid list key (2502).',
    ],
]);

it('fails a call whose body says it failed, in the API\'s own words', function (Closure $client, array $failure, array $success, string $message) {
    Http::fake(['*' => Http::response($failure)]);

    expect(fn () => $client()->get('/conversations.info'))->toThrow(ApiRequestFailed::class, $message);
})->with('failures in the body');

it('passes a call whose body says it worked', function (Closure $client, array $failure, array $success) {
    Http::fake(['*' => Http::response($success)]);

    expect($client()->get('/conversations.info'))->toBe($success);
})->with('failures in the body');

it('says when monday.com is limiting the account', function () {
    Http::fake(['*' => Http::response(['error_message' => 'Complexity budget exhausted', 'error_code' => 'ComplexityException'])]);

    expect(fn () => MondayClient::withToken('monday-token')->query('{ me { id } }'))
        ->toThrow(ApiRequestFailed::class, 'monday.com error: Complexity budget exhausted (ComplexityException). monday.com is limiting the account; try again in a moment.');
});

it('says how long Telegram asks to wait', function () {
    Http::fake(['*' => Http::response(['ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests', 'parameters' => ['retry_after' => 60]], 429)]);

    expect(fn () => TelegramClient::withToken('123:abc')->post('/sendMessage', ['chat_id' => 1, 'text' => 'hi']))
        ->toThrow(ApiRequestFailed::class, 'Telegram error 429: Too Many Requests (try again in 60s).');
});
