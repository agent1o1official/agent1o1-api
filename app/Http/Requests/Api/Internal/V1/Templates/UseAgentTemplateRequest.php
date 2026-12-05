<?php

namespace App\Http\Requests\Api\Internal\V1\Templates;

use App\Http\Requests\Api\Internal\V1\Agents\Concerns\ValidatesModelSource;
use App\Rules\AllowedModel;
use App\Rules\PublicModel;
use Illuminate\Foundation\Http\FormRequest;

class UseAgentTemplateRequest extends FormRequest
{
    use ValidatesModelSource;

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
            'name' => ['required', 'string', 'max:255'],
            'model_catalog_id' => ['bail', 'nullable', 'uuid', new PublicModel, new AllowedModel($this->route('workspace'))],
            // Where the new agent's model runs, as picked alongside it; left out, the workspace's choice.
            ...$this->modelSourceRules(),
        ];
    }
}
