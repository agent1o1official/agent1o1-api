<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Models\AgentSession;

/**
 * Links back into the app from a channel.
 */
class ChannelLinks
{
    public static function session(AgentSession $session): string
    {
        return config('app.frontend_url')."/{$session->workspace_id}/agents/{$session->agent_id}/edit?session={$session->id}";
    }

    public static function agents(string $workspaceId): string
    {
        return config('app.frontend_url')."/{$workspaceId}/agents";
    }

    public static function home(): string
    {
        return (string) config('app.frontend_url');
    }
}
