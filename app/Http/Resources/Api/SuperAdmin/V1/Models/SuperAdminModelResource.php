<?php

namespace App\Http\Resources\Api\SuperAdmin\V1\Models;

use Agent1o1\Inference\Access\CatalogIndex;
use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use App\Models\Billing\Plan;
use App\Services\Ai\Operations\ModelRouteDescriber;
use App\Services\Billing\ModelPlanGate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * A catalog entry as an operator sees it, routes included: which provider
 * serves each, whether the platform can run it, what it costs and how it last
 * tested. Unlike the user-facing resource it shows the real backends, and it
 * never carries a key.
 *
 * @mixin ModelCatalog
 */
class SuperAdminModelResource extends JsonResource
{
    /**
     * The plans a list of models is limited to, keyed by id and loaded once for
     * the whole list; without them each model looks its own plan up.
     *
     * @var Collection<string, Plan>|null
     */
    private ?Collection $plans = null;

    /**
     * @param  Collection<string, Plan>  $plans
     */
    public function withPlans(Collection $plans): static
    {
        $this->plans = $plans;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $describer = app(ModelRouteDescriber::class);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'display_name' => $this->display_name,
            'brand' => $this->brand,
            'description' => $this->description,
            'strengths' => $this->strengths ?? [],
            'speed' => $this->speed?->value,
            'cost_tier' => $this->cost_tier,
            'capabilities' => $this->capabilities,
            'is_active' => (bool) $this->is_active,
            'is_internal' => (bool) $this->is_internal,
            'sort_order' => $this->sort_order,
            'status' => $this->status(),
            'retires_at' => $this->retires_at,
            'replacement_slug' => $this->replacement_slug,
            'min_plan' => ($minPlan = $this->minPlan()) === null ? null : [
                'id' => $minPlan->id,
                'slug' => $minPlan->slug,
                'name' => $minPlan->name,
            ],
            'routes' => $this->whenLoaded('routes', fn () => $this->routes
                ->map(fn (ModelRoute $route): array => $describer->describe($route, $this->brand))
                ->values()
                ->all()),
            // What a member with no keys of their own is offered, and labels
            // two choosable routes share (members see only the first).
            'members_preview' => $this->whenLoaded('routes', fn (): array => ['Automatic', ...$this->memberLabels()->unique()->values()->all()]),
            'duplicate_member_labels' => $this->whenLoaded('routes', fn (): array => $this->memberLabels()->duplicates()->unique()->values()->all()),
            'runnable' => $this->whenLoaded('routes', fn (): string => $this->runnable()),
            'created_at' => $this->created_at,
        ];
    }

    private function minPlan(): ?Plan
    {
        return $this->plans?->get((string) $this->min_plan_id) ?? app(ModelPlanGate::class)->minimumPlanOf($this->resource);
    }

    /**
     * @return Collection<int, string>
     */
    private function memberLabels(): Collection
    {
        return $this->routes
            ->filter(fn (ModelRoute $route): bool => $route->is_enabled && $route->member_selectable && ModelCatalogResolver::providerIsConfigured($route->execution_provider))
            ->map(fn (ModelRoute $route): string => CatalogIndex::labelFor($route->member_label, $this->brand))
            ->values();
    }

    /**
     * Who can run it, from its switched-on routes. platform: the platform has
     * a key for at least one. own_keys_only: only workspaces that bring a key
     * of their own. none: nobody, so every call for it is refused as "not set
     * up" (for a built-in default, every member who hasn't picked a model).
     */
    private function runnable(): string
    {
        $enabled = $this->routes->where('is_enabled', true);

        return match (true) {
            $enabled->contains(fn (ModelRoute $route): bool => ModelCatalogResolver::providerIsConfigured($route->execution_provider)) => 'platform',
            $enabled->contains(fn (ModelRoute $route): bool => config("byok.providers.{$route->execution_provider}") !== null) => 'own_keys_only',
            default => 'none',
        };
    }

    /**
     * draft: never in service. active: in service. deprecated: in service, a
     * retirement is announced. overdue: in service past its retirement date.
     * retired: taken out of service.
     */
    private function status(): string
    {
        return match (true) {
            ! $this->is_active && ($this->retires_at !== null || filled($this->replacement_slug)) => 'retired',
            ! $this->is_active => 'draft',
            $this->retires_at?->isPast() => 'overdue',
            $this->retires_at !== null => 'deprecated',
            default => 'active',
        };
    }
}
