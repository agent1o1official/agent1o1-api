<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Contracts\ConversationAudience;
use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Agents\Models\AgentSession;
use App\Enums\Channels\ChannelMessageDirection;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelMessage;

/**
 * Whether a channel conversation is one person's: WhatsApp, SMS, email and
 * hosted pages always are; elsewhere only a direct message is, which the
 * latest inbound message records (`is_direct`).
 */
class ChannelAudience implements ConversationAudience
{
    public function isOneToOne(AgentSession $session): bool
    {
        $conversation = ChannelConversation::query()->where('agent_session_id', $session->id)->first(['id', 'channel']);

        if ($conversation === null) {
            return true;
        }

        if (in_array($conversation->channel, [Channel::Whatsapp, Channel::Sms, Channel::Email, Channel::Hosted], true)) {
            return true;
        }

        $latest = ChannelMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('direction', ChannelMessageDirection::Inbound)
            ->latest('created_at')
            ->first(['payload']);

        return (bool) ($latest?->payload['is_direct'] ?? false);
    }
}
