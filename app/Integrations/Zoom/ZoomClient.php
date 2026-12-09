<?php

namespace App\Integrations\Zoom;

use App\Integrations\ApiKeyServiceClient;

/**
 * Zoom, with a bearer token.
 */
class ZoomClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Zoom';
    }

    protected function baseUrl(): string
    {
        return 'https://api.zoom.us/v2';
    }

    protected function credentialedHosts(): array
    {
        return ['zoom.us'];
    }
}
