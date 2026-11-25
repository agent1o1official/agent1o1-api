<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;

/**
 * Hiding staged models from the available list, or bringing them back.
 */
class IgnoreProviderModelsRequest extends ReasonRequest
{
    use SelectsProviderModels;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), ...$this->selectionRules()];
    }
}
