<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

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
