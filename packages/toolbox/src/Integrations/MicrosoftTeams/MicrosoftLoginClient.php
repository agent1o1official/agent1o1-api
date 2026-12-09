<?php

namespace Agent1o1\Toolbox\Integrations\MicrosoftTeams;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Http\BodyFormat;

/**
 * Microsoft's identity platform, where an app trades its own credentials,
 * sent as a form, for a token.
 */
class MicrosoftLoginClient extends ApiClient
{
    public function name(): string
    {
        return 'Microsoft';
    }

    protected function baseUrl(): string
    {
        return 'https://login.microsoftonline.com';
    }

    protected function authentication(): Authentication
    {
        return Authentication::none();
    }

    protected function bodyFormat(): BodyFormat
    {
        return BodyFormat::Form;
    }
}
