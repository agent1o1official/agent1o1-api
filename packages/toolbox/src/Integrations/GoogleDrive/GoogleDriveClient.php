<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

/**
 * The Google Drive API. Uploads go to their own host, given in full.
 * These requests have always gone without an Accept header.
 */
class GoogleDriveClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Drive';
    }

    protected function baseUrl(): string
    {
        return 'https://www.googleapis.com/drive/v3';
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
}
