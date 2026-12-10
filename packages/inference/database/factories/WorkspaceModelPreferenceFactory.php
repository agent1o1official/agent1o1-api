<?php

namespace Agent1o1\Inference\Database\Factories;

use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use Agent1o1\Inference\Models\WorkspaceModelPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A workspace's choice of source for one model. The workspace is the app's,
 * so give it a `workspace_id`.
 *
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
