<?php

namespace Database\Factories\Ai;

use App\Models\Ai\ModelCatalog;
use App\Models\Ai\ModelRoute;
use App\Models\Ai\WorkspaceModelPreference;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkspaceModelPreference>
 */
class WorkspaceModelPreferenceFactory extends Factory
{
    protected $model = WorkspaceModelPreference::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => fn () => app(WorkspaceService::class)->create(User::factory()->create(), ['name' => fake()->company()])->id,
            'model_catalog_id' => ModelCatalog::factory(),
            'strict' => false,
        ];
    }

    public function route(ModelRoute $route, bool $strict = false): static
    {
        return $this->state(fn (): array => ['model_catalog_id' => $route->model_catalog_id, 'model_route_id' => $route->id, 'strict' => $strict]);
    }

    public function ownKey(ModelCatalog $catalog, string $provider, bool $strict = false): static
    {
        return $this->state(fn (): array => ['model_catalog_id' => $catalog->id, 'own_key_provider' => $provider, 'strict' => $strict]);
    }
}
