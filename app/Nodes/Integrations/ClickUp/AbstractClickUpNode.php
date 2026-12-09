<?php

namespace App\Nodes\Integrations\ClickUp;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeConfig;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\ClickUp\ClickUpClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared request, error handling, validation and result shaping for the ClickUp
 * node family, on API v2. The personal token goes in the `Authorization` header
 * as it is (no "Bearer"). Times are milliseconds since 1970, sent and returned as
 * text. Work is arranged workspace (called a team in the API) > space > folder >
 * list > task; a list may sit straight in a space.
 */
#[Integration(key: 'clickup', name: 'ClickUp')]
abstract class AbstractClickUpNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use DescribedByAttributes;
    use ReadsNodeConfig;
    use ResolvesConnectorCredential;

    /**
     * The ClickUp client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function clickUpClient(RunContext $run, array $config): ClickUpClient
    {
        return ClickUpClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * Call ClickUp and return the decoded body.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query  null values are dropped; a list value is sent once per item as `name[]`
     * @param  array<string, mixed>|null  $body  null values are dropped
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    protected function clickup(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): array
    {
        return $this->clickUpClient($run, $config)->request($method, $path, $query, $body);
    }

    /**
     * Call ClickUp and return the response as it is, for a node that treats a 404 as an answer.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $body
     */
    protected function clickupResponse(RunContext $run, array $config, string $method, string $path, array $query = [], ?array $body = null): Response
    {
        return $this->clickUpClient($run, $config)->send($method, $path, $query, $body);
    }

    /**
     * Throws ClickUp's error for a failed response, worded by the client.
     *
     * @throws ApiRequestFailed
     */
    protected function assertOk(Response $response): void
    {
        ClickUpClient::check($response);
    }

    /**
     * A numeric id (workspace, space, folder, list) from a setting, checked so it can sit in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function numericId(array $config, string $key, string $label): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException("{$label} is required: pick one from the list.");
        }

        return preg_match('/^\d+$/', $value) === 1 ? $value : throw new InvalidArgumentException("{$label} must be a ClickUp id (a number): pick one from the list.");
    }

    /**
     * A task id (letters and digits) from a setting, checked so it can sit in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function taskId(array $config, string $key = 'task_id'): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException('The task is required.');
        }

        return preg_match('/^[A-Za-z0-9_-]+$/', $value) === 1 ? $value : throw new InvalidArgumentException('The task is not a ClickUp task id: copy it from Create Task or List Tasks.');
    }

    /**
     * A list of numeric ids from a list or comma-separated text.
     *
     * @return list<string>
     *
     * @throws InvalidArgumentException
     */
    protected function numericIds(mixed $value, string $label): array
    {
        $parts = is_array($value) ? $value : preg_split('/[\s,]+/', (string) $value);

        return array_values(array_unique(array_map(fn (mixed $part): string => $this->numericId(['id' => $part], 'id', $label), array_filter((array) $parts, fn (mixed $part): bool => trim((string) $part) !== ''))));
    }

    /**
     * A date setting as ClickUp wants it: milliseconds since 1970 (as a number); null when empty.
     *
     * @param  array<string, mixed>  $config
     */
    protected function millis(array $config, string $key): ?int
    {
        return filled($config[$key] ?? null) ? Carbon::parse((string) $config[$key])->utc()->getTimestampMs() : null;
    }

    /**
     * Milliseconds since 1970 as an ISO date; null when empty.
     */
    protected function isoFromMillis(mixed $value): ?string
    {
        return is_numeric($value) && (int) $value > 0 ? Carbon::createFromTimestampMsUTC((int) $value)->toIso8601String() : null;
    }

    /**
     * The priority setting as ClickUp's number: 1 urgent to 4 low; null for none or unset.
     *
     * @param  array<string, mixed>  $config
     */
    protected function priority(array $config): ?int
    {
        return match ($config['priority'] ?? null) {
            'urgent' => 1,
            'high' => 2,
            'normal' => 3,
            'low' => 4,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $task
     * @return array<string, mixed>
     */
    protected function shapeTask(array $task): array
    {
        return [
            'id' => $task['id'] ?? null,
            'custom_id' => $task['custom_id'] ?? null,
            'name' => $task['name'] ?? null,
            'description' => $task['text_content'] ?? $task['description'] ?? null,
            'status' => data_get($task, 'status.status'),
            'priority' => data_get($task, 'priority.priority'),
            'assignees' => array_values(array_filter(array_map(fn (mixed $user): ?string => is_array($user) ? ($user['username'] ?? $user['email'] ?? null) : null, (array) ($task['assignees'] ?? [])))),
            'assignee_ids' => array_values(array_filter(array_map(fn (mixed $user): ?string => is_array($user) && isset($user['id']) ? (string) $user['id'] : null, (array) ($task['assignees'] ?? [])))),
            'tags' => array_values(array_filter(array_map(fn (mixed $tag): ?string => is_array($tag) ? ($tag['name'] ?? null) : null, (array) ($task['tags'] ?? [])))),
            'due_at' => $this->isoFromMillis($task['due_date'] ?? null),
            'start_at' => $this->isoFromMillis($task['start_date'] ?? null),
            'created_at' => $this->isoFromMillis($task['date_created'] ?? null),
            'updated_at' => $this->isoFromMillis($task['date_updated'] ?? null),
            'updated_ms' => isset($task['date_updated']) ? (string) $task['date_updated'] : null,
            'closed_at' => $this->isoFromMillis($task['date_closed'] ?? null),
            'url' => $task['url'] ?? null,
            'list_id' => data_get($task, 'list.id'),
            'list' => data_get($task, 'list.name'),
            'space_id' => data_get($task, 'space.id'),
            'parent_id' => $task['parent'] ?? null,
            'creator' => data_get($task, 'creator.username'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function workspaceField(): array
    {
        return Field::dynamic('Workspace', 'clickup.workspaces', 'Pick a workspace.', 'Acme');
    }

    /**
     * The space, folder and list pickers, each narrowing the next.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function locationFields(bool $listRequired = true): array
    {
        return [
            'space_id' => Field::dynamic('Space', 'clickup.spaces', null, 'Marketing', dependsOn: ['workspace_id']),
            'folder_id' => Field::advanced(Field::dynamic('Folder', 'clickup.folders', 'Leave empty for a list that sits straight in the space.', 'Campaigns', dependsOn: ['space_id'])),
            'list_id' => Field::dynamic('List', 'clickup.lists', $listRequired ? 'Pick a list.' : null, 'Backlog', dependsOn: ['space_id', 'folder_id']),
        ];
    }

    /**
     * Asks ClickUp who the token belongs to.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $response = ClickUpClient::withToken($check->apiKey())->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', '/user');

        return $check->fromResponse($response, $response->json('user.email') ?? $response->json('user.username'));
    }
}
