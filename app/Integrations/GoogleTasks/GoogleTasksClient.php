<?php

namespace App\Integrations\GoogleTasks;

use App\Integrations\Google\GoogleClient;

/**
 * The Google Tasks API.
 */
class GoogleTasksClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Tasks';
    }

    protected function baseUrl(): string
    {
        return 'https://tasks.googleapis.com/tasks/v1';
    }
}
