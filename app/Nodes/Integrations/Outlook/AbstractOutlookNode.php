<?php

namespace App\Nodes\Integrations\Outlook;

use Agent1o1\Toolbox\Credentials\CredentialCheck;
use Agent1o1\Toolbox\Credentials\CredentialCheckResult;
use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Outlook\OutlookClient;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use InvalidArgumentException;

/**
 * Shared request/error handling for the Outlook node family: mail and
 * calendar through Microsoft Graph, with the account's token resolved by
 * `ResolvesConnectorCredential` like every other integration.
 */
#[Integration(key: 'outlook', name: 'Outlook')]
abstract class AbstractOutlookNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function get(RunContext $run, string $endpoint, array $config, array $query = []): array
    {
        return $this->call($run, 'get', $endpoint, $config, $query);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function post(RunContext $run, string $endpoint, array $config, array $body = []): array
    {
        return $this->call($run, 'post', $endpoint, $config, $body);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function patch(RunContext $run, string $endpoint, array $config, array $body = []): array
    {
        return $this->call($run, 'patch', $endpoint, $config, $body);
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
     * A required text setting, trimmed.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws InvalidArgumentException
     */
    protected function requiredText(array $config, string $key, string $label): string
    {
        $value = trim((string) ($config[$key] ?? ''));

        return $value !== '' ? $value : throw new InvalidArgumentException("{$label} is required.");
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function delete(RunContext $run, string $endpoint, array $config): array
    {
        return $this->call($run, 'delete', $endpoint, $config, []);
    }

    /**
     * Graph answers sends, replies and deletes with an empty 202/204, so
     * those come back as `['ok' => true]`.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function call(RunContext $run, string $method, string $endpoint, array $config, array $params): array
    {
        $client = $this->outlookClient($run, $config);

        $response = match ($method) {
            'get' => $client->send('GET', $endpoint, $params),
            'delete' => $client->send('DELETE', $endpoint),
            'patch' => $client->send('PATCH', $endpoint, body: $params),
            default => $client->send('POST', $endpoint, body: $params),
        };

        $client->ensureSuccessful($response, $endpoint);

        return $response->json() ?? ['ok' => true];
    }

    /**
     * Plain-text bodies and UTC times, so results read the same as Gmail's
     * and Google Calendar's.
     *
     * @param  array<string, mixed>  $config
     */
    protected function outlookClient(RunContext $run, array $config): OutlookClient
    {
        return OutlookClient::for($this->resolveApiCredentials($run, $config))
            ->withoutAcceptHeader()
            ->preferring('outlook.body-content-type="text", outlook.timezone="UTC"');
    }

    /**
     * "a@x.test, B <b@y.test>" → Graph recipients.
     *
     * @return list<array{emailAddress: array{address: string}}>
     */
    protected function recipients(?string $addresses): array
    {
        return collect(preg_split('/[,;]/', (string) $addresses) ?: [])
            ->map(fn (string $address): string => trim(preg_match('/<([^>]+)>/', $address, $match) ? $match[1] : $address))
            ->filter()
            ->map(fn (string $address): array => ['emailAddress' => ['address' => $address]])
            ->values()
            ->all();
    }

    /**
     * Asks Microsoft Graph whose mailbox the token opens.
     */
    public static function checkCredential(CredentialCheck $check): CredentialCheckResult
    {
        $response = OutlookClient::withToken($check->accessToken())->withTimeout(CredentialCheck::TIMEOUT_SECONDS)->send('GET', '/me');

        return $check->fromResponse($response, $response->json('mail') ?? $response->json('userPrincipalName'));
    }
}
