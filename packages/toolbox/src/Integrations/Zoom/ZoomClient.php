<?php

namespace Agent1o1\Toolbox\Integrations\Zoom;

use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;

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
