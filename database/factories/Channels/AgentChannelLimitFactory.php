<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Agents\Agent;
use App\Models\Channels\AgentChannelLimit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgentChannelLimit>
 */
class AgentChannelLimitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'workspace_id' => fn (array $attributes): string => Agent::query()->findOrFail($attributes['agent_id'])->workspace_id,
            'channel' => Channel::Slack,
            'monthly_credits' => 1000,
        ];
    }
}
