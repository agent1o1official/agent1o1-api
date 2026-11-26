<?php

namespace App\Contracts\Channels;

/**
 * An account agents answer on (a Slack install, a Teams organisation, a
 * Discord server): which workspace it belongs to, and whether its direct
 * messages are for agents.
 */
interface ChannelConnection
{
    public function workspaceKey(): string;

    /**
     * Whether a DM that names no agent goes to the connection's default
     * agent. The platform's Slack app shares DMs with the assistant, so
     * only DMs that name an agent are for agents there.
     */
    public function directMessagesGoToAgents(): bool;

    /**
     * Whether the channel's word on who did something is proof of it. Not
     * where a member supplied the secret its requests are signed with (an
     * agent's own Slack app, a WhatsApp number): whoever holds that secret
     * can sign a request in anyone's name, so approvals are never decided
     * from there.
     */
    public function provesSenders(): bool;
}
