<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Channels\ChannelInterest;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelInterest>
 */
class ChannelInterestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => Channel::Telegram,
            'user_id' => User::factory(),
            'workspace_id' => fn (array $attributes): string => app(WorkspaceService::class)
                ->create(User::query()->findOrFail($attributes['user_id']), ['name' => fake()->company()])
                ->id,
            'views' => 1,
            'first_viewed_at' => now(),
            'last_viewed_at' => now(),
        ];
    }

    public function in(Workspace $workspace, User $user): static
    {
        return $this->state(fn (): array => ['workspace_id' => $workspace->id, 'user_id' => $user->id]);
    }

    public function wantsNotice(): static
    {
        return $this->state(fn (): array => ['notify_requested_at' => now()]);
    }
}
