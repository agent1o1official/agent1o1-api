<?php

namespace Agent1o1\Toolbox\Integrations\GoogleTasks;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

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
