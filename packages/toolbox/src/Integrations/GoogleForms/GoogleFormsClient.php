<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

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
