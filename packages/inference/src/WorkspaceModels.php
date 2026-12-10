<?php

namespace Agent1o1\Inference;

use Agent1o1\Inference\Contracts\PlanGate;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\WorkspaceModelSettings;

/**
 * A workspace's default model and what it may pick, as every place that picks
 * or validates a model needs them. A model is allowed when the workspace's
 * admin has not narrowed the list to exclude it (see `WorkspaceModelSettings`)
 * and the workspace's plan includes it (see `PlanGate`).
 *
 * Picking is checked by the `AllowedModel` rule; running is checked again by
 * `ensurePlanAllows()`, so a workspace that downgrades loses a model it can no
 * longer pay for even in agents and workflows saved before the downgrade.
 */
class WorkspaceModels
{
    public function __construct(private readonly PlanGate $plans) {}

    /**
     * The workspace's default model, when it has one that is still usable
     * (active, public and allowed).
     */
    public function default(string $workspaceId): ?ModelCatalog
    {
        $settings = WorkspaceModelSettings::forWorkspace($workspaceId);

        if ($settings->default_model_catalog_id === null || ! $this->allows($workspaceId, $settings->default_model_catalog_id)) {
            return null;
        }

        return ModelCatalog::query()
            ->whereKey($settings->default_model_catalog_id)
            ->where('is_active', true)
            ->where('is_internal', false)
            ->first();
    }

    public function allows(string $workspaceId, string $modelCatalogId): bool
    {
        return WorkspaceModelSettings::forWorkspace($workspaceId)->allows($modelCatalogId)
            && $this->planAllows($workspaceId, $modelCatalogId);
    }

    public function allowsSlug(string $workspaceId, string $slug): bool
    {
        $id = ModelCatalog::query()->where('slug', $slug)->value('id');

        return $id === null || $this->allows($workspaceId, $id);
    }

    /**
     * Whether the workspace's plan includes the model.
     */
    public function planAllows(string $workspaceId, string $modelCatalogId): bool
    {
        $model = ModelCatalog::query()->find($modelCatalogId);

        return $model === null || $this->plans->allows($workspaceId, $model);
    }

    /**
     * Throws when the workspace's plan does not include the model, for the
     * places that run a model (workflow AI steps, agent turns, the assistant)
     * rather than pick one. Internal entries (the platform's own helpers) and
     * slugs that match no catalog entry (raw provider model ids) are not
     * limited by plan.
     */
    public function ensurePlanAllows(string $workspaceId, ModelCatalog|string|null $model): void
    {
        $model = is_string($model)
            ? ModelCatalog::query()->where('slug', $model)->first()
            : $model;

        if ($model === null || $model->is_internal) {
            return;
        }

        $this->plans->ensureAllows($workspaceId, $model);
    }
}
