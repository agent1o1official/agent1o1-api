<?php

namespace Database\Factories\Channels;

use App\Models\Channels\DiscordGuild;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscordGuild>
 */
class DiscordGuildFactory extends Factory
{
    protected $model = DiscordGuild::class;

    /**
     * Pass `workspace_id` (or use `forWorkspace()`).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guild_id' => fake()->unique()->numerify('1##################'),
            'name' => fake()->company(),
        ];
    }

    public function forWorkspace(Workspace $workspace): static
    {
        return $this->state(fn (): array => ['workspace_id' => $workspace->id]);
    }
}
