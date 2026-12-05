<?php

namespace App\Http\Requests\Api\Internal\V1\Workflows;

use App\Http\Requests\Concerns\PicksModel;
use Illuminate\Foundation\Http\FormRequest;

class SuggestWorkflowBuilderNodesRequest extends FormRequest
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
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
