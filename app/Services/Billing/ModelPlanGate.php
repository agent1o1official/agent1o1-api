<?php

namespace App\Services\Billing;

use Agent1o1\Inference\Contracts\PlanGate;
use Agent1o1\Inference\Models\ModelCatalog;
use App\Exceptions\ModelNotOnPlanException;
use App\Models\Billing\Plan;
use App\Models\Workspaces\Workspace;

/**
 * Which plans may use which models. A model limited to a plan (its own
 * minimum plan, else its cost tier's) is allowed once the workspace's plan
 * is at least that high (see `Plan::reaches()`). Without a plan, a workspace
 * may only use models every free plan includes.
 *
 * A model's own minimum plan is looked up by id once per gate, so a list of
 * models checked by one gate asks once per plan rather than once per model.
 *
 * Picking is checked by the `AllowedModel` rule; running is checked again by
 * `WorkspaceModels::ensurePlanAllows()`, so a workspace that downgrades loses
 * a model it can no longer pay for even in agents and workflows saved before
 * the downgrade.
 */
class ModelPlanGate implements PlanGate
{
    /**
     * @var array<string, Plan|null>
     */
    private array $plansById = [];

    public function allows(string $workspaceId, ModelCatalog $model): bool
    {
        return $this->planAllowsModel(self::planFor($workspaceId), $model);
    }

    /**
     * @throws ModelNotOnPlanException
     */
    public function ensureAllows(string $workspaceId, ModelCatalog $model): void
    {
        if (! $this->allows($workspaceId, $model)) {
            throw new ModelNotOnPlanException($model, $this->requiredPlanFor($model));
        }
    }

    /**
     * Whether `$plan` (the workspace's current plan, null when it has none)
     * may use `$model`.
     */
    public function planAllowsModel(?Plan $plan, ModelCatalog $model): bool
    {
        $minimum = $this->requiredPlanFor($model);

        if ($minimum === null) {
            return true;
        }

        return $plan === null
            ? $minimum->creditsMonthly() <= 0
            : $plan->reaches($minimum);
    }

    /**
     * The cheapest plan allowed to use `$model`: its own minimum plan, else
     * its cost tier's (`billing.model_access.min_plan_by_cost_tier`), else
     * null when every plan may use it.
     */
    public function requiredPlanFor(ModelCatalog $model): ?Plan
    {
        return $this->minimumPlanOf($model) ?? $this->minimumPlanForCostTier($model->cost_tier);
    }

    /**
     * The minimum plan set on `$model` itself, if any.
     */
    public function minimumPlanOf(ModelCatalog $model): ?Plan
    {
        if ($model->min_plan_id === null) {
            return null;
        }

        if (! array_key_exists($model->min_plan_id, $this->plansById)) {
            $this->plansById[$model->min_plan_id] = Plan::query()->find($model->min_plan_id);
        }

        return $this->plansById[$model->min_plan_id];
    }

    /**
     * The cheapest plan allowed a model of this cost tier, or null when the
     * tier is open to every plan (or its configured plan does not exist).
     */
    public function minimumPlanForCostTier(?int $costTier): ?Plan
    {
        $slug = config("billing.model_access.min_plan_by_cost_tier.{$costTier}");

        if (! is_string($slug) || $slug === '') {
            return null;
        }

        return once(fn (): ?Plan => Plan::query()->where('slug', $slug)->first());
    }

    /**
     * The plan that applies to the workspace right now, or null when it has
     * none.
     */
    public static function planFor(string $workspaceId): ?Plan
    {
        return Workspace::query()->find($workspaceId)?->currentPlan();
    }
}
