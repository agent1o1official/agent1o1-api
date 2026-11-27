<?php

namespace Database\Factories\Channels;

use App\Enums\Channels\Channel;
use App\Enums\Channels\ChannelStatus;
use App\Models\Channels\ChannelSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelSetting>
 */
class ChannelSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => Channel::Telegram,
            'status' => ChannelStatus::Enabled,
        ];
    }

    public function forChannel(Channel $channel, ChannelStatus $status = ChannelStatus::Enabled): static
    {
        return $this->state(fn (): array => ['channel' => $channel, 'status' => $status]);
    }
}
