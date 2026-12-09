<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;
use Illuminate\Http\Client\PendingRequest;

/**
 * Outlook mail and calendars through Microsoft Graph, with the account's
 * OAuth token. A `Prefer` header can ask Graph for plain-text bodies or UTC
 * times. An error is an `error.message`; the error names the endpoint.
 */
class OutlookClient extends ApiClient
{
    private ?string $preference = null;

    private bool $asksForJson = true;

    public function name(): string
    {
        return 'Outlook';
    }

    /**
     * The same client, sending `Prefer: $preference` on every request.
     */
    public function preferring(string $preference): static
    {
        $client = clone $this;
        $client->preference = $preference;

        return $client;
    }

    /**
     * The same client, sending no Accept header.
     */
    public function withoutAcceptHeader(): static
    {
        $client = clone $this;
        $client->asksForJson = false;

        return $client;
    }

    protected function baseUrl(): string
    {
        return 'https://graph.microsoft.com/v1.0';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::endpoint('error.message');
    }

    protected function acceptsJson(): bool
    {
        return $this->asksForJson;
    }

    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $this->preference === null ? $request : $request->withHeaders(['Prefer' => $this->preference]);
    }
}
