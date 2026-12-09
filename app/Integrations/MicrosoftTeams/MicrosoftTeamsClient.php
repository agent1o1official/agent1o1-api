<?php

namespace App\Integrations\MicrosoftTeams;

use App\Integrations\ApiKeyServiceClient;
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
