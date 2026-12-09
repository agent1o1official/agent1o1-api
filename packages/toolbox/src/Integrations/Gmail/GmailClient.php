<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

/**
 * The Gmail API.
 * These requests have always gone without an Accept header.
 */
class GmailClient extends GoogleClient
{
    public function name(): string
    {
        return 'Gmail';
    }

    protected function baseUrl(): string
    {
        return 'https://gmail.googleapis.com/gmail/v1';
    }

    /**
     * Only null values are dropped; an empty value is sent.
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null);
    }

    protected function acceptsJson(): bool
    {
        return false;
    }

    /**
     * A body is sent as it is, an empty one as `[]`.
     */
    protected function encodeBody(array $body): array
    {
        return $body;
    }
}
