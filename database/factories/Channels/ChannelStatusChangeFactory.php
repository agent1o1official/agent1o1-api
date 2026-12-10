<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelStatus;
use App\Models\Channels\ChannelStatusChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelStatusChange>
 */
class ChannelStatusChangeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => Channel::Telegram,
            'from_status' => ChannelStatus::Enabled,
            'to_status' => ChannelStatus::Disabled,
            'reason' => fake()->sentence(),
            'source' => ChannelStatusChange::SOURCE_ADMIN,
        ];
    }
}
