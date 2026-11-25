<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Services\SuperAdmin\Models\Discovery\ProviderModelFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Saving the list's current filters under a name the team can reuse.
 */
class SaveFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'filters' => ['required', 'array'],
            ...DiscoveryFilterRules::rules('filters.'),
            'filters.sort' => ['sometimes', Rule::in(ProviderModelFilter::SORTS)],
            'filters.direction' => ['sometimes', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $input = (array) $this->validated('filters');

        return [...DiscoveryFilterRules::normalize($input), ...array_intersect_key($input, ['sort' => true, 'direction' => true])];
    }
}
