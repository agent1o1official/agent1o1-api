<?php

namespace App\Http\Requests\Api\Internal\V1\Workflows;

use App\Http\Requests\Concerns\PicksModel;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A builder assist helper that takes nothing but the model to run on
 * (explain, suggest improvements): see `WorkflowBuilderAssistant`.
 */
class WorkflowBuilderAssistRequest extends FormRequest
{
    use PicksModel;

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
            // The model picked in the builder; left out, the builder's own default.
            ...$this->modelRules(),
        ];
    }
}
