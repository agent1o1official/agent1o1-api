<?php

namespace App\Nodes\Integrations\Trello;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Http\ApiCredentials;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeConfig;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Trello\TrelloClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the Trello
 * node family. Trello takes the app's API key and the member's token as `key` and
 * `token` in the query of every call; the connection holds both. Ids are 24
 * letters and digits (a board also has an 8-character short link), and are
 * checked before they go in a URL.
 */
#[Integration(key: 'trello', name: 'Trello')]
abstract class AbstractTrelloNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    /**
     * Call Trello and return the decoded body.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query  null values are dropped; booleans are sent as true and false
     * @param  array<string, mixed>|null  $body
     * @return array<int|string, mixed>
     *
     * @throws RuntimeException
     */
    protected function trello(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): array
    {
        $response = $this->trelloResponse($run, $config, $method, $path, $query, $body);

        $this->assertOk($response);

        return (array) ($response->json() ?? []);
    }

    /**
     * Call Trello and return the response as it is, for a node that treats a 404 as an answer.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     */
    protected function trelloResponse(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): Response
    {
        [$appKey, $token] = $this->login($run, $config);

        return TrelloClient::for(new ApiCredentials($token, ['app_key' => $appKey]))->send($method, $path, $query, $body);
    }

    /**
     * The API key and the token of the connection.
     *
     * @param  array<string, mixed>  $config
     * @return array{0: string, 1: string}
     *
     * @throws InvalidArgumentException
     */
    protected function login(RunContext $run, array $config): array
    {
        $data = $this->resolveCredentialData($run, $config);
        $token = trim((string) ($config['access_token'] ?? $data['api_key'] ?? ''));
        $appKey = trim((string) ($data['app_key'] ?? ''));

        return $token !== '' && $appKey !== '' ? [$appKey, $token] : throw new InvalidArgumentException('Connect Trello: both its API key and its token are needed.');
    }

    /**
     * @throws RuntimeException
     */
    protected function assertOk(Response $response): void
    {
        TrelloClient::check($response);
    }

    /**
     * An id from a setting, checked so it can sit in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function id(array $config, string $key, string $label): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException("{$label} is required: pick one from the list.");
        }

        return preg_match('/^[A-Za-z0-9]+$/', $value) === 1 ? $value : throw new InvalidArgumentException("{$label} is not a valid Trello id: pick one from the list.");
    }

    /**
     * A list of ids from a list or comma-separated text.
     *
     * @return list<string>
     *
     * @throws InvalidArgumentException
     */
    protected function ids(mixed $value, string $label): array
    {
        $parts = is_array($value) ? $value : preg_split('/[\s,]+/', (string) $value);

        return array_values(array_unique(array_map(fn (mixed $part): string => $this->id(['id' => $part], 'id', $label), array_filter((array) $parts, fn (mixed $part): bool => trim((string) $part) !== ''))));
    }

    /**
     * A date setting as Trello wants it: UTC, ISO 8601; null when empty.
     *
     * @param  array<string, mixed>  $config
     */
    protected function date(array $config, string $key): ?string
    {
        return filled($config[$key] ?? null) ? Carbon::parse((string) $config[$key])->utc()->format('Y-m-d\TH:i:s.v\Z') : null;
    }

    /**
     * The position setting: top, bottom, or a number.
     *
     * @param  array<string, mixed>  $config
     */
    protected function position(array $config): string|int|float|null
    {
        $pos = $config['position'] ?? null;

        return match (true) {
            in_array($pos, ['top', 'bottom'], true) => $pos,
            is_numeric($pos) => $pos + 0,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array<string, mixed>
     */
    protected function shapeCard(array $card): array
    {
        return [
            'id' => $card['id'] ?? null,
            'name' => $card['name'] ?? null,
            'description' => $card['desc'] ?? null,
            'url' => $card['shortUrl'] ?? $card['url'] ?? null,
            'list_id' => $card['idList'] ?? null,
            'board_id' => $card['idBoard'] ?? null,
            'due' => $card['due'] ?? null,
            'due_complete' => (bool) ($card['dueComplete'] ?? false),
            'archived' => (bool) ($card['closed'] ?? false),
            'labels' => array_values(array_filter(array_map(fn (mixed $label): ?string => is_array($label) ? ($label['name'] ?? $label['color'] ?? null) : null, (array) ($card['labels'] ?? [])))),
            'label_ids' => array_values((array) ($card['idLabels'] ?? [])),
            'member_ids' => array_values((array) ($card['idMembers'] ?? [])),
            'last_activity' => $card['dateLastActivity'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $action
     * @return array<string, mixed>
     */
    protected function shapeAction(array $action): array
    {
        $data = (array) ($action['data'] ?? []);

        return [
            'id' => $action['id'] ?? null,
            'type' => $action['type'] ?? null,
            'date' => $action['date'] ?? null,
            'member' => data_get($action, 'memberCreator.fullName'),
            'username' => data_get($action, 'memberCreator.username'),
            'card_id' => data_get($data, 'card.id'),
            'card_name' => data_get($data, 'card.name'),
            'board_id' => data_get($data, 'board.id'),
            'list' => data_get($data, 'listAfter.name') ?? data_get($data, 'list.name'),
            'list_before' => data_get($data, 'listBefore.name'),
            'text' => $data['text'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function boardField(string $title = 'Board'): array
    {
        return Field::dynamic($title, 'trello.boards', 'Pick a board.', 'Marketing');
    }

    /**
     * @return array<string, mixed>
     */
    protected function listField(string $title = 'List'): array
    {
        return Field::dynamic($title, 'trello.lists', 'Pick a list on the board.', 'To do', dependsOn: ['board_id']);
    }

    /**
     * Asks Trello who the token belongs to; it needs the API key too.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $key = $check->apiKey();
        $appKey = trim($check->value('app_key'));

        if ($appKey === '') {
            return $check->failed("{$check->appName} needs the API key as well as the token.");
        }

        $response = TrelloClient::for(new ApiCredentials($key, ['app_key' => $appKey]))->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', '/members/me', ['fields' => 'fullName,username']);

        return $check->fromResponse($response, $response->json('username') ?? $response->json('fullName'));
    }
}
