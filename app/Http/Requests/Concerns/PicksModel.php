<?php

namespace App\Http\Requests\Concerns;

use App\Models\Ai\ModelCatalog;
use App\Rules\AllowedModel;
use Illuminate\Validation\Rule;

/**
 * An optional `model_catalog_id` the member picked to run one AI call on:
 * shared by every request that takes a model from the picker, so they all
 * accept the same entries (active, public, and allowed in the route's
 * workspace by its admin and its plan: see `AllowedModel`).
 */
trait PicksModel
{
    /**
     * @return array<string, mixed>
     */
    protected function modelRules(): array
    {
        return [
            'model_catalog_id' => [
                'nullable',
                'uuid',
                Rule::exists('model_catalog', 'id')->where('is_active', 1)->where('is_internal', 0),
                new AllowedModel($this->route('workspace')),
            ],
        ];
    }

    /**
     * The model picked, or null to run on the feature's own default.
     */
    public function pickedModel(): ?ModelCatalog
    {
        $id = $this->validated('model_catalog_id');

        return is_string($id) ? ModelCatalog::query()->find($id) : null;
    }
}
