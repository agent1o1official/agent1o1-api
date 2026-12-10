<?php

namespace Agent1o1\Inference\Database\Factories;

use Agent1o1\Inference\Enums\ModelPriceSource;
use Agent1o1\Inference\Enums\ModelPriceStatus;
use Agent1o1\Inference\Models\ModelPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModelPrice>
 */
class ModelPriceFactory extends Factory
{
    protected $model = ModelPrice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => 'openai',
            'model_id' => 'gpt-'.fake()->unique()->numberBetween(1, 99999),
            'input_per_mtok' => 2.5,
            'output_per_mtok' => 10,
            'source' => ModelPriceSource::ProviderList,
            'status' => ModelPriceStatus::Verified,
            'verified_at' => now(),
            'checked_at' => now(),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => ['status' => ModelPriceStatus::Unverified, 'verified_at' => null]);
    }

    public function demo(): static
    {
        return $this->state(fn (): array => ['status' => ModelPriceStatus::Demo, 'verified_at' => null, 'source' => ModelPriceSource::Config]);
    }

    public function priced(float $input, float $output): static
    {
        return $this->state(fn (): array => ['input_per_mtok' => $input, 'output_per_mtok' => $output]);
    }

    public function stale(int $days = 200): static
    {
        return $this->state(fn (): array => ['checked_at' => now()->subDays($days)]);
    }
}
