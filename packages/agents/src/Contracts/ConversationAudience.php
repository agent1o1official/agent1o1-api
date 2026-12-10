<?php

namespace Agent1o1\Agents\Contracts;

use Agent1o1\Agents\Models\AgentSession;

/**
 * Who reads a conversation along with the agent. Conversations on channels
 * (Slack, WhatsApp, a hosted page) are the app's, so the app tells.
 */
interface ConversationAudience
{
    /**
     * Whether only the session's member reads it: the app itself (no
     * channel thread), a one-to-one channel, or a direct message on a
     * channel that has shared places too.
     */
    public function isOneToOne(AgentSession $session): bool;
}
