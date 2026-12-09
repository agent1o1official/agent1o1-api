<?php

namespace App\Integrations\DropboxSign;

use Agent1o1\Toolbox\Http\Authentication;
use App\Integrations\ApiKeyServiceClient;

/**
 * Dropbox Sign (formerly HelloSign): the API key as the basic-auth user,
 * with no password.
 */
class DropboxSignClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'Dropbox Sign';
    }

    protected function baseUrl(): string
    {
        return 'https://api.hellosign.com/v3';
    }

    protected function authentication(): Authentication
    {
        return Authentication::basic($this->credentials->token, '');
    }
}
