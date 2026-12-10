<?php

namespace App\Authorization;

use Agent1o1\Agents\Contracts\MemberPermissions;
use App\Enums\Workspaces\Permission;
use App\Models\User;
use App\Models\Workspaces\Workspace;

/**
 * Answers the agent engine's permission questions from the member's role in
 * the workspace (`WorkspaceContext`).
 */
class AgentPermissions implements MemberPermissions
{
    public function allows(string $workspaceId, ?string $userId, string $permission): bool
    {
        $user = $userId === null ? null : User::query()->find($userId);
        $workspace = Workspace::query()->find($workspaceId);

        if ($user === null || $workspace === null) {
            return false;
        }

        return WorkspaceContext::resolveRole($workspace, $user)?->has(Permission::from($permission)) ?? false;
    }
}
