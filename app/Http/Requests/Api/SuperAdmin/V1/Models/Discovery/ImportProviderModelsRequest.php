<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;

/**
 * Importing discovered models into the catalog, with the reason every
 * catalog change it makes is audited under.
 */
class ImportProviderModelsRequest extends ReasonRequest
{
    use ImportOptionRules, SelectsProviderModels;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), ...$this->selectionRules(), ...$this->optionRules()];
    }
}
