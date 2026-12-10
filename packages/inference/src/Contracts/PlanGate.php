<?php

namespace Agent1o1\Inference\Contracts;

use Agent1o1\Inference\Models\ModelCatalog;

/**
 * Whether a workspace's plan includes a model. Plans belong to the app's
 * billing: the AI layer only asks, through `WorkspaceModels`, before a model
 * is picked or run.
 */
interface PlanGate
{
    /**
     * Whether the workspace's current plan may use the model.
     */
    public function allows(string $workspaceId, ModelCatalog $model): bool;

    /**
     * Throws when the workspace's current plan does not include the model,
     * with a message that tells the member what to do about it.
     */
    public function ensureAllows(string $workspaceId, ModelCatalog $model): void;
}
