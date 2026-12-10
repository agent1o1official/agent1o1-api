<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\ChannelAdapter;
use App\Services\Channels\Discord\DiscordAdapter;
use App\Services\Channels\Email\EmailAdapter;
use App\Services\Channels\Slack\SlackAdapter;
use App\Services\Channels\Teams\TeamsAdapter;
use App\Services\Channels\Telegram\TelegramAdapter;
use App\Services\Channels\WhatsApp\WhatsAppAdapter;
use InvalidArgumentException;

/**
 * The adapter for each channel agents can be deployed to.
 */
class ChannelAdapters
{
    public function for(Channel $channel): ChannelAdapter
    {
        return match ($channel) {
            Channel::Slack => app(SlackAdapter::class),
            Channel::Email => app(EmailAdapter::class),
            Channel::Teams => app(TeamsAdapter::class),
            Channel::Discord => app(DiscordAdapter::class),
            Channel::Telegram => app(TelegramAdapter::class),
            Channel::Whatsapp => app(WhatsAppAdapter::class),
            default => throw new InvalidArgumentException("Agents can't be reached on {$channel->label()} yet."),
        };
    }

    /**
     * The adapter, or null for a channel that has none (a hosted page talks
     * to its visitors directly).
     */
    public function tryFor(Channel $channel): ?ChannelAdapter
    {
        return in_array($channel, [Channel::Slack, Channel::Email, Channel::Teams, Channel::Discord, Channel::Telegram, Channel::Whatsapp], true) ? $this->for($channel) : null;
    }
}
