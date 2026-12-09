<?php

namespace App\Integrations\GoogleForms;

use App\Integrations\Google\GoogleClient;

/**
 * The Google Forms API.
 */
class GoogleFormsClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Forms';
    }

    protected function baseUrl(): string
    {
        return 'https://forms.googleapis.com/v1';
    }
}
