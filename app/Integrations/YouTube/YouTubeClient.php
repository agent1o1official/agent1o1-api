<?php

namespace App\Integrations\YouTube;

use App\Integrations\Google\GoogleClient;

/**
 * The YouTube API.
 */
class YouTubeClient extends GoogleClient
{
    public function name(): string
    {
        return 'YouTube';
    }

    protected function baseUrl(): string
    {
        return 'https://www.googleapis.com/youtube/v3';
    }
}
