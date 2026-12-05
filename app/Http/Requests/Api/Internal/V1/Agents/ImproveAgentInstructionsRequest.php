<?php

namespace App\Http\Requests\Api\Internal\V1\Agents;

use App\Http\Requests\Api\Internal\V1\Agents\Concerns\ValidatesModelSource;
use App\Http\Requests\Concerns\PicksModel;
use Illuminate\Foundation\Http\FormRequest;

class ImproveAgentInstructionsRequest extends FormRequest
{
    use PicksModel, ValidatesModelSource;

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
            'instructions' => ['sometimes', 'nullable', 'string'],
            'request' => ['nullable', 'string', 'max:2000'],
            // The model picked in the builder, saved or not; left out, the agent's saved model.
            ...$this->modelRules(),
            // Where the picked model runs, as picked in the builder; left out, the agent's saved choice.
            ...$this->modelSourceRules(),
        ];
    }
}
