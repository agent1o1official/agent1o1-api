<?php

namespace Database\Factories\Channels;

use App\Models\Agents\Agent;
use App\Models\Channels\TelegramBot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TelegramBot>
 */
class TelegramBotFactory extends Factory
{
    protected $model = TelegramBot::class;

    /**
     * A connected bot for a fresh agent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'workspace_id' => fn (array $attributes): string => Agent::query()->findOrFail($attributes['agent_id'])->workspace_id,
            'bot_id' => '777',
            'bot_username' => 'acme_sales_bot',
            'bot_token' => '777:test-token',
            'webhook_secret' => 'tg-secret',
            'answers_groups' => true,
            'connected_at' => now(),
        ];
    }

    public function forAgent(Agent $agent): static
    {
        return $this->state(fn (): array => ['agent_id' => $agent->id, 'workspace_id' => $agent->workspace_id]);
    }
}
