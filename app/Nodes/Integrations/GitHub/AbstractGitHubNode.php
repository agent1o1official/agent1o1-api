<?php

namespace App\Nodes\Integrations\GitHub;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GitHub\GitHubClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use InvalidArgumentException;

/**
 * Shared request/error-handling for the GitHub node family
 * (docs/NODES_CATALOG.md's "Priority 1" list). Resolves the access token via
 * `ResolvesConnectorCredential`: a workspace-scoped `ConnectorCredential`
 * referenced by `config['credential_id']`, or a plain `access_token` config
 * field for nodes configured before `ConnectorCredential` existed.
 */
#[Integration(key: 'github', name: 'GitHub')]
abstract class AbstractGitHubNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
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
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function patch(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'patch', $endpoint, $config, $params);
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
    protected function delete(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'delete', $endpoint, $config, $params);
    }

    /**
     * The number of the last page of a list, read from GitHub's `Link` header.
     * A list that fits one page has no header and so one page.
     *
     * @param  array<string, mixed>  $config
     */
    protected function lastPage(RunContext $run, string $endpoint, array $config, int $perPage): int
    {
        $client = $this->gitHubClient($run, $config);
        $response = $client->ensureSuccessful($client->send('GET', $endpoint, ['per_page' => $perPage, 'page' => 1]), $endpoint);

        return preg_match('/[?&]page=(\d+)[^>]*>;\s*rel="last"/', (string) $response->header('Link'), $match) === 1 ? (int) $match[1] : 1;
    }

    /**
     * The `owner/name` of a repository, checked so it can only name one: it is
     * put straight into the request path.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function repo(array $config): string
    {
        $repo = trim((string) ($config['repo'] ?? ''));

        // Two names of letters, digits, `_`, `.` and `-`, neither of them only dots (`..` would climb out of /repos).
        if (preg_match('#^(?!\.+/)[A-Za-z0-9_.-]+/(?!\.+$)[A-Za-z0-9_.-]+$#', $repo) !== 1) {
            throw new InvalidArgumentException('GitHub: the repository must look like owner/name.');
        }

        return $repo;
    }

    /**
     * A path segment (a branch, a file path) encoded for the URL, keeping the
     * slashes of a path.
     */
    protected function segment(string $value): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $value)));
    }

    /**
     * The GitHub client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function gitHubClient(RunContext $run, array $config): GitHubClient
    {
        return GitHubClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * `null` params (an unset optional filter) are dropped rather than sent,
     * since an empty value is not the same as "omit this filter". A delete
     * without params still says its (empty) body is JSON, as it always has.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function call(RunContext $run, string $method, string $endpoint, array $config, array $params): array
    {
        $client = $this->gitHubClient($run, $config);
        $params = array_filter($params, fn (mixed $value): bool => $value !== null);

        return match ($method) {
            'get' => $client->get($endpoint, $params),
            'delete' => $params === [] ? $client->request('DELETE', $endpoint, headers: ['Content-Type' => 'application/json']) : $client->delete($endpoint, body: $params),
            default => $client->request($method, $endpoint, body: $params),
        };
    }

    /**
     * Asks GitHub whose token it is.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $response = GitHubClient::withToken($check->accessToken())->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', '/user');

        return $check->fromResponse($response, $response->json('login'));
    }
}
