<?php

namespace App\Services\Channels;

use App\Contracts\Channels\ChannelAdapter;
use App\Enums\Channels\Channel;
use App\Services\Channels\Slack\SlackAdapter;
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
            default => throw new InvalidArgumentException("Agents can't be reached on {$channel->label()} yet."),
        };
    }
}
