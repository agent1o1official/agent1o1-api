<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Channels\ChannelIdentity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelIdentity>
 */
class ChannelIdentityFactory extends Factory
{
    protected $model = ChannelIdentity::class;

    /**
     * Pass `connection_type` and `connection_id` (or use a deployment's).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => Channel::Slack,
            'external_user_id' => 'U'.fake()->unique()->numerify('########'),
            'email' => fake()->safeEmail(),
            'display_name' => fake()->name(),
            'checked_at' => now(),
        ];
    }
}
