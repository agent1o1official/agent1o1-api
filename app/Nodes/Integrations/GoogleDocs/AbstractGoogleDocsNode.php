<?php

namespace App\Nodes\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use App\Contracts\ChecksConnectorCredential;
use App\Contracts\DeclaresEffect;
use App\Contracts\NodeContract;
use App\Integrations\GoogleDocs\GoogleDocsClient;
use App\Models\Runs\Run;
use App\Nodes\Concerns\DescribedByAttributes;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;

/**
 * Shared request/error-handling for the Google Docs node family. Resolves
 * the access token via `ResolvesConnectorCredential`: the same
 * workspace-scoped `ConnectorCredential` (`gmail` connector, whose OAuth
 * scopes cover every Google product node) used by `AbstractGmailNode`.
 */
#[Integration(key: 'google_docs', name: 'Google Docs')]
abstract class AbstractGoogleDocsNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksGoogleCredential;
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function get(Run $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'get', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function post(Run $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'post', $endpoint, $config, $params);
    }

    /**
     * The GoogleDocs client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function googleDocsClient(Run $run, array $config): GoogleDocsClient
    {
        return GoogleDocsClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * Failures are worded by the client, naming the endpoint.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function call(Run $run, string $method, string $endpoint, array $config, array $params): array
    {
        $client = $this->googleDocsClient($run, $config);

        return $method === 'get' ? $client->get($endpoint, $params) : $client->post($endpoint, $params);
    }
}
