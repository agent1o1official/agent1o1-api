<?php

namespace Database\Factories\Ai;

use App\Models\Ai\ProviderModelImportRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderModelImportRule>
 */
class ProviderModelImportRuleFactory extends Factory
{
    protected $model = ProviderModelImportRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'New Anthropic models',
            'filter' => ['brand' => ['anthropic']],
            'options' => ['mode' => 'auto'],
            'is_enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn (): array => ['is_enabled' => false]);
    }
}
