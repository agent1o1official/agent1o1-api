<?php

namespace App\Integrations\WhatsApp;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Http\Errors\ErrorFormat;

/**
 * Meta's WhatsApp Cloud API on the Graph API, with a business number's
 * access token. An error is an `error.message` with a numeric `error.code`.
 */
class WhatsAppClient extends ApiClient
{
    public function name(): string
    {
        return 'WhatsApp';
    }

    protected function baseUrl(): string
    {
        return 'https://graph.facebook.com/v21.0';
    }

    protected function errorFormat(): ErrorFormat
    {
        return ErrorFormat::endpoint('error.message');
    }
}
