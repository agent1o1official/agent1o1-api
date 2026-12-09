<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSlides;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

/**
 * The Google Slides API.
 */
class GoogleSlidesClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Slides';
    }

    protected function baseUrl(): string
    {
        return 'https://slides.googleapis.com/v1';
    }
}
