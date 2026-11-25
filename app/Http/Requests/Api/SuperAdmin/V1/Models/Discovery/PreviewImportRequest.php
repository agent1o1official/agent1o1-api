<?php

namespace App\Http\Requests\Api\SuperAdmin\V1\Models\Discovery;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What an import would do. Writes nothing, so it needs no reason.
 */
class PreviewImportRequest extends FormRequest
{
    use ImportOptionRules, SelectsProviderModels;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...$this->selectionRules(), ...$this->optionRules()];
    }
}
