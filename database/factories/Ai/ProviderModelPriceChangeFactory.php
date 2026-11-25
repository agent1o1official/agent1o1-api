<?php

namespace Database\Factories\Ai;

use App\Models\Ai\ProviderModel;
use App\Models\Ai\ProviderModelPriceChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderModelPriceChange>
 */
class ProviderModelPriceChangeFactory extends Factory
{
    protected $model = ProviderModelPriceChange::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_model_id' => ProviderModel::factory(),
            'provider' => 'openrouter',
            'model_id' => 'qwen/qwen3-32b',
            'old_pricing' => ['input' => 1, 'output' => 2, 'cache_read' => null, 'cache_write' => null],
            'new_pricing' => ['input' => 1.5, 'output' => 2, 'cache_read' => null, 'cache_write' => null],
            'change_ratio' => 0.5,
            'detected_at' => now(),
        ];
    }

    public function forModel(ProviderModel $model): static
    {
        return $this->state(fn (): array => ['provider_model_id' => $model->id, 'provider' => $model->provider, 'model_id' => $model->model_id, 'model_catalog_id' => $model->model_catalog_id]);
    }

    public function acknowledged(): static
    {
        return $this->state(fn (): array => ['acknowledged_at' => now()]);
    }
}
