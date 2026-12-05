<?php

namespace App\Http\Requests\Api\Internal\V1\Assistant;

use App\Models\Assistant\Assistant;
use App\Models\Workspaces\Workspace;
use App\Rules\AllowedModel;
use App\Rules\PublicModel;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAssistantRequest extends FormRequest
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
            'instructions' => ['sometimes', 'nullable', 'string', 'max:'.config('assistant.limits.instructions_max_chars')],
            // Sending back the assistant's saved model always passes, even once it is retired.
            'model_catalog_id' => ['bail', 'sometimes', 'nullable', 'uuid', new PublicModel(current: $this->savedModelId()), new AllowedModel($this->route('workspace'))],
        ];
    }

    /**
     * The model the member's assistant is saved with, if it has one yet.
     */
    private function savedModelId(): ?string
    {
        $workspace = $this->route('workspace');

        if (! $workspace instanceof Workspace || $this->user() === null) {
            return null;
        }

        return Assistant::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $this->user()->id)
            ->value('model_catalog_id');
    }
}
