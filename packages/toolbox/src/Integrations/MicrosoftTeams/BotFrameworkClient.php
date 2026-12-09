<?php

namespace Agent1o1\Toolbox\Integrations\MicrosoftTeams;

use Agent1o1\Toolbox\Http\ApiClient;

/**
 * The Bot Framework Connector API, as the platform's Teams bot. Each
 * conversation names its own `serviceUrl`, stored as `service_url`; the
 * token is the bot's own, from `MicrosoftLoginClient`.
 */
class BotFrameworkClient extends ApiClient
{
    public function name(): string
    {
        return 'Microsoft Teams';
    }

    protected function baseUrl(): string
    {
        return rtrim($this->credentials->value('service_url'), '/');
    }
}
