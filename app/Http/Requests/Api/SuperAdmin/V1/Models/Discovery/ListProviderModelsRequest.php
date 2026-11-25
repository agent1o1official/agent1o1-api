<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Services\SuperAdmin\Models\Discovery\ProviderModelFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Browsing the staged provider models: the filters, the sort and the page.
 */
class ListProviderModelsRequest extends FormRequest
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
            ...DiscoveryFilterRules::rules(),
            'sort' => ['sometimes', Rule::in(ProviderModelFilter::SORTS)],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:200'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            ...DiscoveryFilterRules::normalize($this->validated()),
            ...$this->safe()->only(['sort', 'direction']),
        ];
    }
}
