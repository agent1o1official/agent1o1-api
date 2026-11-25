<?php

namespace Database\Factories\Channels;

use App\Enums\Channels\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Models\Agents\Agent;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelDeployment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelDeployment>
 */
class ChannelDeploymentFactory extends Factory
{
    protected $model = ChannelDeployment::class;

    /**
     * A workspace-wide default on a fresh Slack install for a fresh agent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $agent = Agent::factory()->create();
        $install = AssistantSlackInstall::query()->create([
            'slack_team_id' => 'T'.fake()->unique()->numerify('########'),
            'team_name' => fake()->company(),
            'bot_token' => 'xoxb-test',
            'bot_user_id' => 'UBOT',
            'workspace_id' => $agent->workspace_id,
        ]);

        return [
            'workspace_id' => $agent->workspace_id,
            'agent_id' => $agent->id,
            'channel' => Channel::Slack,
            'connection_type' => $install->getMorphClass(),
            'connection_id' => $install->id,
            'scope' => DeploymentScope::Default,
            'external_ref' => '',
        ];
    }

    public function on(AssistantSlackInstall $install, Agent $agent): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $agent->workspace_id,
            'agent_id' => $agent->id,
            'connection_type' => $install->getMorphClass(),
            'connection_id' => $install->id,
        ]);
    }

    /**
     * Owns one Slack channel.
     */
    public function inChannel(string $channelId, ?string $name = null): static
    {
        return $this->state(fn (): array => [
            'scope' => DeploymentScope::Channel,
            'external_ref' => $channelId,
            'external_name' => $name,
        ]);
    }

    /**
     * Only reachable by name.
     */
    public function available(): static
    {
        return $this->state(fn (array $attributes): array => [
            'scope' => DeploymentScope::Available,
            'external_ref' => $attributes['agent_id'],
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn (): array => ['enabled' => false]);
    }
}
