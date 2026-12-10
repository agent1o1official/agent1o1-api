<?php

namespace Agent1o1\Agents\Contracts;

/**
 * The timezone an agent works in for a member: theirs, else their
 * workspace's, so "today" in a turn matches their calendar. The app
 * provides it, since members and workspaces are the app's.
 */
interface MemberTimezone
{
    public function for(string $workspaceId, ?string $userId): string;
}
