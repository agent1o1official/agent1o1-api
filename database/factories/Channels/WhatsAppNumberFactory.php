<?php

namespace Database\Factories\Channels;

use App\Models\Agents\Agent;
use App\Models\Channels\WhatsAppNumber;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WhatsAppNumber>
 */
class WhatsAppNumberFactory extends Factory
{
    protected $model = WhatsAppNumber::class;

    /**
     * A connected number for a fresh agent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agent_id' => Agent::factory(),
            'workspace_id' => fn (array $attributes): string => Agent::query()->findOrFail($attributes['agent_id'])->workspace_id,
            'phone_number_id' => fake()->unique()->numerify('10##########'),
            'display_phone' => '+1 555 0100',
            'verified_name' => 'Acme',
            'access_token' => 'wa-token',
            'app_secret' => 'wa-app-secret',
            'verify_token' => Str::random(32),
            'connected_at' => now(),
        ];
    }

    public function forAgent(Agent $agent): static
    {
        return $this->state(fn (): array => ['agent_id' => $agent->id, 'workspace_id' => $agent->workspace_id]);
    }

    /**
     * Created, not yet given its credentials.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => [
            'phone_number_id' => null,
            'display_phone' => null,
            'verified_name' => null,
            'access_token' => null,
            'app_secret' => null,
            'connected_at' => null,
        ]);
    }
}
