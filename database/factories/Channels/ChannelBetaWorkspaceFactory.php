<?php

namespace Database\Factories\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Channels\ChannelBetaWorkspace;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelBetaWorkspace>
 */
class ChannelBetaWorkspaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => Channel::Telegram,
            'workspace_id' => fn () => app(WorkspaceService::class)
                ->create(User::factory()->create(), ['name' => fake()->company()])
                ->id,
        ];
    }
}
