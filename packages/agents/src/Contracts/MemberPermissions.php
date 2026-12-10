<?php

namespace Agent1o1\Agents\Contracts;

/**
 * Whether a workspace member may do something an agent would do for them.
 * Roles and permissions belong to the app's workspaces.
 */
interface MemberPermissions
{
    /** Change an agent's own settings, such as its instructions. */
    public const string MANAGE_AGENT = 'agent.manage';

    /** Create, edit and import the workspace's skills. */
    public const string MANAGE_SKILLS = 'agent.skill.manage';

    /**
     * False for a member who is gone, or whose role lacks the permission.
     */
    public function allows(string $workspaceId, ?string $userId, string $permission): bool;
}
