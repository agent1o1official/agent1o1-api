<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Agents\AgentSession;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelConversation>
 */
class ChannelConversationFactory extends Factory
{
    protected $model = ChannelConversation::class;

    /**
     * A Slack thread in channel `C1`, on a fresh deployment unless one is
     * given (`forDeployment()`).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $threadTs = fake()->unique()->numerify('17########.######');

        return [
            'deployment_id' => ChannelDeployment::factory(),
            'workspace_id' => fn (array $attributes): string => $this->deployment($attributes)->workspace_id,
            'agent_session_id' => fn (array $attributes): string => AgentSession::factory()
                ->forAgent($this->deployment($attributes)->agent)
                ->create(['origin' => Channel::Slack])
                ->id,
            'channel' => Channel::Slack,
            'connection_type' => fn (array $attributes): string => $this->deployment($attributes)->connection_type,
            'connection_id' => fn (array $attributes): string => $this->deployment($attributes)->connection_id,
            'thread_key' => "C1:{$threadTs}",
            'context' => ['team_id' => 'T1', 'channel' => 'C1', 'thread_ts' => $threadTs],
            'last_inbound_at' => now(),
        ];
    }

    public function forDeployment(ChannelDeployment $deployment): static
    {
        return $this->state(fn (): array => ['deployment_id' => $deployment->id]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function deployment(array $attributes): ChannelDeployment
    {
        return ChannelDeployment::query()->with('agent')->findOrFail($attributes['deployment_id']);
    }
}
