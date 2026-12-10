<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\System\Concerns;

use Agent1o1\Agents\Enums\Channel;

/**
 * The agent channel a super admin route names, or a 404 for anything else
 * (including the web app and the API, which can't be switched).
 */
trait ResolvesManagedChannel
{
    protected function managedChannel(string $channel): Channel
    {
        $resolved = Channel::tryFrom($channel);

        abort_if($resolved === null || ! $resolved->isExternal(), 404, 'No such agent channel.');

        return $resolved;
    }
}
