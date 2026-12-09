<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

/**
 * The Google Sheets API.
 * These requests have always gone without an Accept header.
 */
class GoogleSheetsClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Sheets';
    }

    protected function baseUrl(): string
    {
        return 'https://sheets.googleapis.com/v4';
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
