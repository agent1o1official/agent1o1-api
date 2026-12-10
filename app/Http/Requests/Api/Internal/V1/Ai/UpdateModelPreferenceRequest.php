<?php

namespace App\Http\Requests\Api\Internal\V1\Ai;

use Agent1o1\Inference\Access\CatalogIndexRepository;
use Agent1o1\Inference\Access\SourceId;
use Agent1o1\Inference\Access\SourcePreference;
use App\Enums\Workspaces\Permission;
use App\Models\Workspaces\Workspace;
use App\Services\Ai\WorkspaceModelView;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Where the workspace runs one model: `source` is an id from that model's
 * `sources[]` in the picker (`auto` for the operator's order), and must be
 * available now; `strict` runs it there only, never falling back.
 */
class UpdateModelPreferenceRequest extends FormRequest
{
    private ?SourcePreference $preference = null;

    /**
     * Checked before validation, so a member who can't change the workspace
     * is told so rather than shown validation errors.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permission::WorkspaceUpdate->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:80'],
            'strict' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $catalogId = (string) $this->route('modelCatalogId');
            $index = app(CatalogIndexRepository::class)->get();

            if (! ($index->entries[$catalogId]['public'] ?? false)) {
                $validator->errors()->add('source', 'This model is not offered.');

                return;
            }

            /** @var Workspace $workspace */
            $workspace = $this->route('workspace');
            $id = (string) $this->input('source');
            $source = collect(WorkspaceModelView::forSeat($workspace->id, $this->user()->id)->sources($catalogId))
                ->firstWhere('id', $id);

            if ($source === null || ! $source['is_available']) {
                $validator->errors()->add('source', $source === null ? 'This source is not offered for this model.' : 'This source is not available right now.');

                return;
            }

            $this->preference = SourceId::resolve($id, $index->enabledRoutes($catalogId), $this->boolean('strict'));
        }];
    }

    /**
     * The validated choice.
     */
    public function preference(): SourcePreference
    {
        return $this->preference ?? SourcePreference::automatic();
    }
}
