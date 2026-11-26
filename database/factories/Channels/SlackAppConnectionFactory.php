<?php

namespace Database\Factories\Channels;

use App\Models\Agents\Agent;
use App\Models\Channels\SlackAppConnection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlackAppConnection>
 */
class SlackAppConnectionFactory extends Factory
{
    protected $model = SlackAppConnection::class;

    /**
     * A connected app for a fresh agent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'workspace_id' => fn (array $attributes): string => Agent::query()->findOrFail($attributes['agent_id'])->workspace_id,
            'slack_team_id' => 'T'.fake()->unique()->numerify('########'),
            'team_name' => fake()->company(),
            'bot_user_id' => 'UAPP',
            'bot_token' => 'xoxb-own-app',
            'signing_secret' => 'own-app-secret',
            'connected_at' => now(),
        ];
    }

    public function forAgent(Agent $agent): static
    {
        return $this->state(fn (): array => ['agent_id' => $agent->id, 'workspace_id' => $agent->workspace_id]);
    }

    /**
     * Created, not yet given its token and secret.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => [
            'slack_team_id' => null,
            'team_name' => null,
            'bot_user_id' => null,
            'bot_token' => null,
            'signing_secret' => null,
            'connected_at' => null,
        ]);
    }
}
