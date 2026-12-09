<?php

namespace App\Nodes\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Gmail\GmailClient;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use InvalidArgumentException;

/**
 * Shared request/error-handling for the Gmail node family
 * (docs/NODES_CATALOG.md's "Priority 1" list). Resolves the access token via
 * `ResolvesConnectorCredential`: a workspace-scoped `ConnectorCredential`
 * referenced by `config['credential_id']`, or a plain `access_token` config
 * field for nodes configured before `ConnectorCredential` existed.
 */
#[Integration(key: 'gmail', name: 'Gmail')]
abstract class AbstractGmailNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksGoogleCredential;
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function get(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'get', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function post(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'post', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function put(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'put', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function patch(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'patch', $endpoint, $config, $params);
    }

    /**
     * Gmail answers a delete with an empty 204, so it comes back as an empty array.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function delete(RunContext $run, string $endpoint, array $config): array
    {
        return $this->call($run, 'delete', $endpoint, $config, []);
    }

    /**
     * An id from a setting, ready to sit in a URL.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function pathId(array $config, string $key, string $label): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        return $value !== '' ? rawurlencode($value) : throw new InvalidArgumentException("{$label} is required.");
    }

    /**
     * The Gmail client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function gmailClient(RunContext $run, array $config): GmailClient
    {
        return GmailClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * Failures are worded by the client, naming the endpoint.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function call(RunContext $run, string $method, string $endpoint, array $config, array $params): array
    {
        $client = $this->gmailClient($run, $config);

        return match ($method) {
            'get' => $client->get($endpoint, $params),
            'delete' => $client->delete($endpoint),
            default => $client->request($method, $endpoint, body: $params),
        };
    }
}
