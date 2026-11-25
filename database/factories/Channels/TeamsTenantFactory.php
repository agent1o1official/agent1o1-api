<?php

namespace Database\Factories\Channels;

use App\Models\Channels\TeamsTenant;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamsTenant>
 */
class TeamsTenantFactory extends Factory
{
    protected $model = TeamsTenant::class;

    /**
     * Pass `workspace_id` (or use `forWorkspace()`).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => fake()->uuid(),
            'service_url' => 'https://smba.trafficmanager.net/amer/',
        ];
    }

    public function forWorkspace(Workspace $workspace): static
    {
        return $this->state(fn (): array => ['workspace_id' => $workspace->id]);
    }
}
