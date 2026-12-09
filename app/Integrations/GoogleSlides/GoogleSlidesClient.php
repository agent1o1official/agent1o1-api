<?php

namespace App\Integrations\GoogleSlides;

use App\Integrations\Google\GoogleClient;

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
