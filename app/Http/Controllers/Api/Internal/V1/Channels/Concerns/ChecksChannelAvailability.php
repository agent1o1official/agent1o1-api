<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels\Concerns;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelAvailability;

/**
 * Refuses setting a channel up while the platform has it closed to the
 * workspace: coming soon, disabled, in beta without it, or not on its plan.
 */
trait ChecksChannelAvailability
{
    protected function ensureChannelAvailable(Workspace $workspace, Channel $channel): void
    {
        app(ChannelAvailability::class)->ensureDeployable($workspace, $channel);
    }
}
