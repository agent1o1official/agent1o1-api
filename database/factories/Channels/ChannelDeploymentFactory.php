<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Models\Agents\Agent;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelDeployment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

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
        return [
            'agent_id' => Agent::factory(),
            'workspace_id' => fn (array $attributes): string => Agent::query()->findOrFail($attributes['agent_id'])->workspace_id,
            'channel' => Channel::Slack,
            'connection_type' => (new AssistantSlackInstall)->getMorphClass(),
            'connection_id' => fn (array $attributes): string => AssistantSlackInstall::query()->create([
                'slack_team_id' => 'T'.fake()->unique()->numerify('########'),
                'team_name' => fake()->company(),
                'bot_token' => 'xoxb-test',
                'bot_user_id' => 'UBOT',
                'workspace_id' => $attributes['workspace_id'],
            ])->id,
            'scope' => DeploymentScope::Default,
            'external_ref' => '',
        ];
    }

    /**
     * `$agent` on `$install`: the shared Slack app, an agent's own, a Teams
     * organisation or a Discord server.
     */
    public function on(Model $install, Agent $agent): static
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

    /**
     * `$agent` at `<$localPart>@<agent mail domain>`.
     */
    public function email(Agent $agent, string $localPart): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $agent->workspace_id,
            'agent_id' => $agent->id,
            'channel' => Channel::Email,
            'connection_type' => 'workspace',
            'connection_id' => $agent->workspace_id,
            'scope' => DeploymentScope::Channel,
            'external_ref' => $localPart,
        ]);
    }

    /**
     * `$agent`'s public page at `/a/<$slug>`.
     *
     * @param  array<string, mixed>  $settings
     */
    public function hosted(Agent $agent, string $slug, array $settings = []): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $agent->workspace_id,
            'agent_id' => $agent->id,
            'channel' => Channel::Hosted,
            'connection_type' => 'workspace',
            'connection_id' => $agent->workspace_id,
            'scope' => DeploymentScope::Channel,
            'external_ref' => $slug,
            'settings' => $settings,
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn (): array => ['enabled' => false]);
    }
}
