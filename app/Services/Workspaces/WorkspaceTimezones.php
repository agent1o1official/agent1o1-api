<?php

namespace App\Services\Workspaces;

use Agent1o1\Agents\Contracts\MemberTimezone;
use Agent1o1\Toolbox\Support\Timezones;
use App\Models\User;
use App\Models\Workspaces\Workspace;

/**
 * A member's own timezone, else their workspace's, else the default
 * (`User::timezoneIn()`). With no member, the workspace's.
 */
class WorkspaceTimezones implements MemberTimezone
{
    public function for(string $workspaceId, ?string $userId): string
    {
        $workspace = Workspace::query()->find($workspaceId);

        return ($userId !== null ? User::query()->find($userId) : null)?->timezoneIn($workspace)
            ?? $workspace->timezone
            ?? Timezones::DEFAULT;
    }
}
