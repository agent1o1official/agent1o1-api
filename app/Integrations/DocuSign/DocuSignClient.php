<?php

namespace App\Integrations\DocuSign;

use App\Integrations\ApiKeyServiceClient;

/**
 * DocuSign eSignature, with a bearer token. The address depends on the
 * account, so every request gives a full URL.
 */
class DocuSignClient extends ApiKeyServiceClient
{
    public function name(): string
    {
        return 'DocuSign';
    }

    /**
     * Every DocuSign account has its own address, so requests give a full URL.
     */
    protected function baseUrl(): string
    {
        return '';
    }
}
