<?php

namespace App\Http\Requests\Api\Internal\V1\Assistant;

use App\Http\Requests\Api\Internal\V1\Agents\Concerns\ValidatesModelSource;
use App\Models\Assistant\Assistant;
use App\Models\Workspaces\Workspace;
use App\Rules\AllowedModel;
use App\Rules\PublicModel;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAssistantRequest extends FormRequest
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
            'instructions' => ['sometimes', 'nullable', 'string', 'max:'.config('assistant.limits.instructions_max_chars')],
            // Sending back the assistant's saved model always passes, even once it is retired.
            'model_catalog_id' => ['bail', 'sometimes', 'nullable', 'uuid', new PublicModel(current: $this->savedAssistant()?->model_catalog_id), new AllowedModel($this->route('workspace'))],
            ...$this->modelSourceRules(),
        ];
    }

    /**
     * The assistant whose source this changes: the member's own.
     */
    protected function modelSourceOwner(): ?Assistant
    {
        return $this->savedAssistant();
    }

    /**
     * The member's assistant as saved, if it exists yet.
     */
    private function savedAssistant(): ?Assistant
    {
        $workspace = $this->route('workspace');

        if (! $workspace instanceof Workspace || $this->user() === null) {
            return null;
        }

        return once(fn (): ?Assistant => Assistant::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $this->user()->id)
            ->first());
    }
}
