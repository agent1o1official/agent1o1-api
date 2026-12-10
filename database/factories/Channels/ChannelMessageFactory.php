<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Models\Channels\ChannelMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelMessage>
 */
class ChannelMessageFactory extends Factory
{
    protected $model = ChannelMessage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => Channel::Slack,
            'direction' => ChannelMessageDirection::Inbound,
            'idempotency_key' => 'slack:event:'.fake()->unique()->uuid(),
            'status' => ChannelMessageStatus::Received,
        ];
    }
}
