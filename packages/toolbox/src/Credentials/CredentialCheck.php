<?php

namespace Agent1o1\Toolbox\Credentials;

use Agent1o1\Toolbox\Integrations\ConnectorException;
use Closure;
use Illuminate\Http\Client\Response;

/**
 * One check of a connected account, handed to the integration's
 * `ChecksConnectorCredential::checkCredential()`: the account's stored
 * fields, its access token on demand, and the usual ways to answer.
 */
final readonly class CredentialCheck
{
    public const int TIMEOUT_SECONDS = 10;

    /**
     * @param  array<string, mixed>  $data  The account's stored fields.
     * @param  string  $connectorKey  The connector the account belongs to, such as `zoho_books`.
     * @param  Closure(): string  $accessToken  A usable access token, refreshed first when it needs it, exactly as a run would get it.
     */
    public function __construct(
        private array $data,
        public string $appName,
        public string $connectorKey,
        private Closure $accessToken,
    ) {}

    /**
     * A stored field as a string, untrimmed; empty when it isn't there.
     */
    public function value(string $field): string
    {
        return (string) ($this->data[$field] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * The trimmed API key.
     *
     * @throws ConnectorException when there is none
     */
    public function apiKey(): string
    {
        $key = trim($this->value('api_key'));

        return $key !== '' ? $key : throw new ConnectorException("{$this->appName} needs an API key.");
    }

    /**
     * A usable access token, refreshed first when it needs it, exactly as a
     * run would get it.
     *
     * @throws ConnectorException
     */
    public function accessToken(): string
    {
        return ($this->accessToken)();
    }

    /**
     * Judges the provider's answer: a refused account, an unexpected reply,
     * or connected (as `$account` when known).
     */
    public function fromResponse(Response $response, ?string $account): CredentialCheckResult
    {
        if ($response->status() === 401 || $response->status() === 403) {
            return $this->rejected();
        }

        if (! $response->successful()) {
            return $this->failed("{$this->appName} didn't respond as expected (HTTP {$response->status()}). Try again in a moment.");
        }

        return $this->passed("Connected to {$this->appName}.", $account);
    }

    public function rejected(): CredentialCheckResult
    {
        return $this->failed("{$this->appName} rejected this account's access. Reconnect it to keep it working.");
    }

    public function passed(string $message, ?string $account = null): CredentialCheckResult
    {
        return new CredentialCheckResult(true, $message, $account);
    }

    public function failed(string $message): CredentialCheckResult
    {
        return new CredentialCheckResult(false, $message);
    }
}
