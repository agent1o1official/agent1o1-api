<?php

namespace Database\Factories\Ai;

use App\Models\Ai\ProviderModelSavedFilter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderModelSavedFilter>
 */
class ProviderModelSavedFilterFactory extends Factory
{
    protected $model = ProviderModelSavedFilter::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => 'Cheap tool-use models', 'filters' => ['tool_use' => true, 'max_input_price' => 1]];
    }
}
