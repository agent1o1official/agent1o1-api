<?php

namespace App\Http\Requests\Api\Internal\V1\Agents;

use App\Rules\AllowedModel;
use App\Rules\PublicModel;
use Illuminate\Foundation\Http\FormRequest;

class DraftAgentRequest extends FormRequest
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
            'prompt' => ['required', 'string', 'max:4000'],
            'model_catalog_id' => ['bail', 'required', 'uuid', new PublicModel, new AllowedModel($this->route('workspace'))],
        ];
    }
}
