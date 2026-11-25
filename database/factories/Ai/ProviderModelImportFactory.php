<?php

namespace Database\Factories\Ai;

use App\Enums\Ai\ProviderModelImportStatus;
use App\Models\Ai\ProviderModelImport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderModelImport>
 */
class ProviderModelImportFactory extends Factory
{
    protected $model = ProviderModelImport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => ProviderModelImportStatus::Succeeded,
            'options' => ['mode' => 'auto'],
            'selection' => ['ids' => []],
            'reason' => 'Adding the new releases to the catalog',
            'total' => 0,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ];
    }
}
