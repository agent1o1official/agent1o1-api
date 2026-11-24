<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Models\Ai\ProviderModel;
use Closure;

/**
 * A bulk action names its models one of two ways, never both: the `ids`
 * ticked on the screen, or the screen's `filter` ("everything matching").
 */
trait SelectsProviderModels
{
    /**
     * @return array<string, mixed>
     */
    protected function selectionRules(): array
    {
        $max = (int) config('model_discovery.import.max_per_request', 1000);

        return [
            'ids' => ['required_without:filter', 'prohibits:filter', 'array', 'min:1', "max:{$max}", function (string $attribute, mixed $value, Closure $fail): void {
                $ids = array_values(array_unique(array_filter((array) $value, 'is_string')));

                if (count($ids) !== count((array) $value) || ProviderModel::query()->whereKey($ids)->count() !== count($ids)) {
                    $fail('Every id must be a staged provider model, listed once.');
                }
            }],
            'ids.*' => ['uuid'],
            'filter' => ['required_without:ids', 'array'],
            ...DiscoveryFilterRules::rules('filter.'),
        ];
    }

    /**
     * @return array{ids: list<string>}|array{filter: array<string, mixed>}
     */
    public function selection(): array
    {
        if ($this->has('ids')) {
            return ['ids' => array_values((array) $this->validated('ids'))];
        }

        return ['filter' => DiscoveryFilterRules::normalize((array) $this->validated('filter', []))];
    }
}
