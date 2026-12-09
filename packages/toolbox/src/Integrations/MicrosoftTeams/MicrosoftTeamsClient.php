<?php

namespace Agent1o1\Toolbox\Integrations\MicrosoftTeams;

use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;
use Illuminate\Http\Client\PendingRequest;

/**
 * Microsoft Graph for Teams meetings, with a bearer token and times in UTC.
 */
class MicrosoftTeamsClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Microsoft Teams';
    }

    protected function baseUrl(): string
    {
        return 'https://graph.microsoft.com/v1.0';
    }

    protected function prepare(PendingRequest $request): PendingRequest
    {
        return $request->withHeaders(['Prefer' => 'outlook.timezone="UTC"']);
    }
}
