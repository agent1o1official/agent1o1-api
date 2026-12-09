<?php

namespace Agent1o1\Toolbox\Integrations\GoogleContacts;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

/**
 * The Google Contacts API.
 */
class GoogleContactsClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Contacts';
    }

    protected function baseUrl(): string
    {
        return 'https://people.googleapis.com/v1';
    }
}
