<?php

namespace App\Nodes\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GoogleTasks\GoogleTasksClient;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;

/**
 * Shared request handling for the Google Tasks node family.
 */
#[Integration(key: 'google_tasks', name: 'Google Tasks')]
abstract class AbstractGoogleTasksNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksGoogleCredential;
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * The GoogleTasks client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function googleTasksClient(RunContext $run, array $config): GoogleTasksClient
    {
        return GoogleTasksClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * `/lists/{id}/tasks` (and `/{taskId}` when given). A list defaults to
     * the account's main one, which Tasks calls `@default`.
     *
     * @param  array<string, mixed>  $config
     */
    protected function tasksPath(array $config, ?string $taskId = null): string
    {
        $path = '/lists/'.rawurlencode((string) (($config['task_list_id'] ?? '') ?: '@default')).'/tasks';

        return $taskId === null ? $path : $path.'/'.rawurlencode($taskId);
    }

    /**
     * A due date as Tasks wants it: midnight UTC of the day given (Tasks
     * keeps only the date). Empty when none was given.
     */
    protected function dueDate(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : substr($value, 0, 10).'T00:00:00.000Z';
    }
}
