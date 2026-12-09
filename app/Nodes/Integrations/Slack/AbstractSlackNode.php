<?php

namespace App\Nodes\Integrations\Slack;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Slack\SlackClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;

/**
 * Shared request/error-handling for the Slack node family
 * (docs/NODES_CATALOG.md's "Priority 1" list). Resolves the access token via
 * `ResolvesConnectorCredential`: a workspace-scoped `ConnectorCredential`
 * referenced by `config['credential_id']`, or a plain `access_token` config
 * field for nodes configured before `ConnectorCredential` existed.
 */
#[Integration(key: 'slack', name: 'Slack')]
abstract class AbstractSlackNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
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
     * Slack's API always answers 200 and signals failure via a body-level
     * `ok: false` + `error` code, not an HTTP status, so a normal
     * `$response->throw()` would never catch a Slack-side failure.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function call(RunContext $run, string $method, string $endpoint, array $config, array $params): array
    {
        $client = $this->slackClient($run, $config);

        return $client->ensureSuccessful($client->method($endpoint, $params, $method === 'post'), $endpoint)->json() ?? [];
    }

    /**
     * The Slack client for the node's connected account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function slackClient(RunContext $run, array $config): SlackClient
    {
        return SlackClient::withToken($this->resolveAccessToken($run, $config));
    }

    /**
     * Asks Slack which user and workspace the token belongs to.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $response = SlackClient::withToken($check->accessToken())->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('POST', '/auth.test', body: []);

        if ($response->successful() && $response->json('ok') !== true) {
            return $check->rejected();
        }

        $account = collect([$response->json('user'), $response->json('team')])->filter()->implode(' @ ');

        return $check->fromResponse($response, $account !== '' ? $account : null);
    }
}
