<?php

namespace App\Http\Requests\Concerns;

use Agent1o1\Inference\Models\ModelCatalog;
use App\Rules\AllowedModel;
use App\Rules\PublicModel;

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
                'bail',
                'nullable',
                'uuid',
                new PublicModel,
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
