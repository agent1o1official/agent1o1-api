<?php

namespace App\Nodes\Integrations\ZohoCliq;

use Agent1o1\Toolbox\Credentials\CrmAccessTokens;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeConfig;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\ZohoCliq\ZohoCliqClient;
use App\Nodes\Integrations\Concerns\ChecksZohoAppCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the Zoho Cliq
 * node family. Cliq shares the Zoho login of the other Zoho apps (see
 * `CrmAccessTokens`) and is called at the data center's `cliq` address on its v2
 * API. A channel is named by its unique name (lower case, digits, `_` and `-`), a
 * chat by its id, a person by their email address.
 */
#[Integration(key: 'zoho_cliq', name: 'Zoho Cliq')]
abstract class AbstractZohoCliqNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksZohoAppCredential;
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    /**
     * Call Zoho Cliq and return the decoded body (an empty array for "no content").
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query  null values are dropped
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    protected function cliq(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): array
    {
        $response = $this->cliqResponse($run, $config, $method, $path, $query, $body);

        $this->assertOk($response);

        return (array) ($response->json() ?? []);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     */
    protected function cliqResponse(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): Response
    {
        $login = app(CrmAccessTokens::class)->zohoApp($this->resolveCredentialData($run, $config), 'cliq');

        return ZohoCliqClient::withToken($login['token'], ['base' => $login['base']])->send($method, $path, $query, $body);
    }

    /**
     * @throws RuntimeException
     */
    protected function assertOk(Response $response): void
    {
        ZohoCliqClient::check($response);
    }

    /**
     * A channel's unique name from a setting, checked so it can sit in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function channelName(array $config, string $key = 'channel'): string
    {
        $value = strtolower(trim((string) ($config[$key] ?? '')));

        if ($value === '') {
            throw new InvalidArgumentException('The channel is required.');
        }

        return preg_match('/^[a-z0-9_-]{1,100}$/', $value) === 1 ? $value : throw new InvalidArgumentException('The channel must be its unique name (lower case letters, digits, _ and -).');
    }

    /**
     * A chat id from a setting, checked so it can sit in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function chatId(array $config, string $key = 'chat_id'): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException('The chat id is required.');
        }

        return preg_match('/^[A-Za-z0-9_-]{3,100}$/', $value) === 1 ? $value : throw new InvalidArgumentException('The chat id may only hold letters, digits, _ and -.');
    }

    /**
     * The chat id behind a channel's unique name.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws RuntimeException
     */
    protected function chatOfChannel(RunContext $run, array $config, string $name): string
    {
        $channel = $this->cliq($run, $config, 'GET', "/channelsbyname/{$name}");
        $chat = $channel['chat_id'] ?? $channel['channel']['chat_id'] ?? $channel['data']['chat_id'] ?? null;

        return filled($chat) ? (string) $chat : throw new RuntimeException("Zoho Cliq did not show the chat of channel \"{$name}\".");
    }

    /**
     * The latest messages of the channel or chat in the settings, newest first.
     *
     * @param  array<string, mixed>  $config
     * @return array{messages: list<array<string, mixed>>, count: int}
     */
    protected function readMessages(RunContext $run, array $config): array
    {
        $chat = filled($config['channel'] ?? null) ? $this->chatOfChannel($run, $config, $this->channelName($config)) : $this->chatId($config);
        $messages = array_values(array_filter((array) ($this->cliq($run, $config, 'GET', "/chats/{$chat}/messages", ['limit' => $this->limit($config, 25)])['data'] ?? []), 'is_array'));

        usort($messages, fn (array $a, array $b): int => (int) ($b['time'] ?? 0) <=> (int) ($a['time'] ?? 0));

        return ['messages' => array_map($this->shapeMessage(...), $messages), 'count' => count($messages)];
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    protected function shapeMessage(array $message): array
    {
        $time = $message['time'] ?? null;
        $text = $message['content']['text'] ?? $message['text'] ?? null;

        return ['id' => isset($message['id']) ? (string) $message['id'] : null, 'text' => is_string($text) ? $text : null, 'type' => $message['type'] ?? null, 'sender_id' => data_get($message, 'sender.id'), 'sender' => data_get($message, 'sender.name'), 'sent_at' => is_numeric($time) ? gmdate('c', intdiv((int) $time, 1000)) : null];
    }

    /**
     * @return array<string, mixed>
     */
    protected function channelField(string $title = 'Channel'): array
    {
        return Field::dynamic($title, 'zoho_cliq.channels', null, 'general');
    }

    /**
     * The most records a list node of this integration reads.
     */
    /**
     * The most records a list node of this integration reads.
     */
    protected function maxLimit(): int
    {
        return 200;
    }
}
