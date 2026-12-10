<?php

namespace App\Services\Ai;

use Agent1o1\Inference\Access\CatalogIndexRepository;
use Agent1o1\Inference\Access\RouteData;
use Agent1o1\Inference\Access\SeatContext;
use Agent1o1\Inference\Access\SeatContextRepository;
use Agent1o1\Inference\Access\SourceId;
use Agent1o1\Inference\Access\SourcePreference;
use Agent1o1\Inference\AiProviderSettings;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\Enums\ModelSourceKind;
use Agent1o1\Inference\Enums\ModelSourceUnavailable;
use Agent1o1\Inference\Enums\PlatformKeyUsage;
use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use Agent1o1\Inference\Models\WorkspaceModelSettings;
use Agent1o1\Inference\PriceGate;
use Agent1o1\Inference\ProviderPauses;
use App\Models\Billing\Plan;
use App\Services\Billing\CreditMeter;
use App\Services\Billing\ModelPlanGate;

/**
 * How the catalog looks from one member's seat in one workspace: whether a
 * model can run and, if not, why and what would fix it; whether it runs on
 * the workspace's own key; whether an admin allows it or made it the
 * default; roughly what a message costs; and the sources it can run on
 * (Automatic, the platform's routes under the operator's labels, and the
 * member's own keys) with the one the workspace chose. Mirrors the order
 * `ByokProviderRegistrar` tries a model's hops in, without registering
 * anything. Never reveals a route's model id or the supplier behind a
 * platform route, only which providers a key could be added for.
 */
class WorkspaceModelView
{
    /**
     * @param  array<int, string>  $ownKeyProviders
     */
    private function __construct(
        private readonly array $ownKeyProviders,
        private readonly PlatformKeyUsage $platformUsage,
        private readonly ?WorkspaceModelSettings $settings,
        private readonly CreditMeter $meter,
        private readonly ModelPlanGate $plans,
        private readonly bool $limitedByPlan = false,
        private readonly ?Plan $plan = null,
        private readonly ?SeatContext $seat = null,
        private readonly bool $canChooseSource = false,
    ) {}

    /**
     * @param  bool  $canChooseSource  whether this member may change the workspace's choice of source
     */
    public static function forMember(string $workspaceId, string $userId, bool $canChooseSource = false): self
    {
        $seat = app(SeatContextRepository::class)->for($workspaceId, $userId);

        return new self(
            app(ByokProviderRegistrar::class)->coveredProviders($workspaceId, $userId),
            $seat->platformUsage,
            WorkspaceModelSettings::forWorkspace($workspaceId),
            app(CreditMeter::class),
            app(ModelPlanGate::class),
            limitedByPlan: true,
            plan: ModelPlanGate::planFor($workspaceId),
            seat: $seat,
            canChooseSource: $canChooseSource,
        );
    }

    /**
     * Only the member's sources (`sources()`), without the allow-list and
     * plan the full view reads: what checking a choice of source needs.
     */
    public static function forSeat(string $workspaceId, string $userId): self
    {
        return new self(
            app(ByokProviderRegistrar::class)->coveredProviders($workspaceId, $userId),
            ($seat = app(SeatContextRepository::class)->for($workspaceId, $userId))->platformUsage,
            null,
            app(CreditMeter::class),
            app(ModelPlanGate::class),
            seat: $seat,
        );
    }

    /**
     * Outside any workspace: the platform's keys only, and no plan to limit by.
     */
    public static function platform(): self
    {
        return new self([], PlatformKeyUsage::Fallback, null, app(CreditMeter::class), app(ModelPlanGate::class));
    }

    /**
     * `$entry->routes` must be loaded with only its enabled routes.
     *
     * @return array{
     *     is_available: bool,
     *     unavailable_reason: ?string,
     *     connect_providers: array<int, array{key: string, label: string}>,
     *     own_key: ?array{provider: string, label: string},
     *     is_allowed: bool,
     *     is_default: bool,
     *     credits_per_message: ?int,
     *     required_plan: ?array{slug: string, name: string},
     *     sources: list<array{id: string, kind: string, label: string, is_available: bool, unavailable_reason: ?string, credits_per_message: ?int}>,
     *     selected_source: string,
     *     strict: bool,
     *     can_choose_source: bool,
     * }
     */
    public function describe(ModelCatalog $entry): array
    {
        $routes = $entry->routes;
        $covered = $routes->contains(fn (ModelRoute $route): bool => $this->ownsKeyFor($route));
        $platformAllowed = $this->platformAllowed($covered);

        $serving = $routes->first(fn (ModelRoute $route): bool => $this->ownsKeyFor($route)
            || ($platformAllowed && ModelCatalogResolver::providerIsConfigured($route->execution_provider)));

        $isAllowed = $this->settings?->allows($entry->id) ?? true;
        // Same rule `ModelPlanGate` enforces on save and on run, cost-tier
        // fallback included, so the picker never offers a model that 422s.
        $requiredPlan = $this->plans->requiredPlanFor($entry);
        $planBlocked = $this->limitedByPlan && ! $this->plans->planAllowsModel($this->plan, $entry);

        $connectable = $this->connectable($routes->pluck('execution_provider')->all());

        // A missing key comes before the plan: upgrading doesn't help a model
        // nothing has a key for, so "Upgrade" shows only once a key covers it.
        $reason = match (true) {
            ! $isAllowed => 'not_allowed',
            $serving === null && $this->platformUsage === PlatformKeyUsage::Never && $connectable !== [] => 'policy_needs_key',
            $serving === null && $connectable !== [] => 'needs_key',
            $serving === null => 'unavailable',
            $planBlocked => 'plan_required',
            default => null,
        };

        $sources = $this->sourceList($entry->id, $platformAllowed, $connectable);
        [$selected, $strict] = $this->selected($entry->id, $sources);
        $selectedSource = collect($sources)->first(fn (array $source): bool => $source['id'] === $selected && $source['is_available']);

        return [
            'is_available' => $reason === null,
            'unavailable_reason' => $reason,
            'connect_providers' => $reason === 'needs_key' || $reason === 'policy_needs_key' ? $connectable : [],
            'own_key' => $serving !== null && $this->ownsKeyFor($serving)
                ? ['provider' => $serving->execution_provider, 'label' => (string) config("byok.providers.{$serving->execution_provider}.label")]
                : null,
            'is_allowed' => $isAllowed,
            'is_default' => $this->settings?->default_model_catalog_id === $entry->id,
            // The cost of the source the workspace chose, when it can run.
            'credits_per_message' => $selectedSource !== null && $selectedSource['kind'] !== ModelSourceKind::Automatic->value
                ? $selectedSource['credits_per_message']
                : $this->creditsFor($serving),
            'required_plan' => $requiredPlan === null ? null : ['slug' => $requiredPlan->slug, 'name' => $requiredPlan->name],
            'sources' => $sources,
            'selected_source' => $selected,
            'strict' => $strict,
            'can_choose_source' => $this->canChooseSource && $this->seat !== null,
        ];
    }

    /**
     * Whether some enabled route of `$entry` could run from this seat right
     * now, on the member's own key or on a configured platform provider the
     * workspace's key policy allows. Ignores the allow-list and the plan:
     * for internal entries no member picks, such as the workflow builder's
     * own. `$entry->routes` must be loaded with only its enabled routes.
     */
    public function canServe(ModelCatalog $entry): bool
    {
        $routes = $entry->routes;
        $platformAllowed = $this->platformAllowed($routes->contains(fn (ModelRoute $route): bool => $this->ownsKeyFor($route)));

        return $routes->contains(fn (ModelRoute $route): bool => $this->ownsKeyFor($route)
            || ($platformAllowed && ModelCatalogResolver::providerIsConfigured($route->execution_provider)));
    }

    /**
     * The sources one entry can run on from this seat, as the picker lists
     * them. Read from the cached catalog index, so checking a choice costs
     * no query.
     *
     * @return list<array{id: string, kind: string, label: string, is_available: bool, unavailable_reason: ?string, credits_per_message: ?int}>
     */
    public function sources(string $catalogId): array
    {
        $routes = app(CatalogIndexRepository::class)->get()->enabledRoutes($catalogId);
        $covered = array_any($routes, fn (RouteData $route): bool => in_array($route->provider, $this->ownKeyProviders, true));

        return $this->sourceList($catalogId, $this->platformAllowed($covered), $this->connectable(array_column($routes, 'provider')));
    }

    /**
     * Automatic first, then each platform route members may choose (under its
     * label, one per label, best priority first), then one own-key source per
     * provider a workspace key can be added for.
     *
     * @param  array<int, array{key: string, label: string}>  $connectable
     * @return list<array{id: string, kind: string, label: string, is_available: bool, unavailable_reason: ?string, credits_per_message: ?int}>
     */
    private function sourceList(string $catalogId, bool $platformAllowed, array $connectable): array
    {
        $index = app(CatalogIndexRepository::class)->get();
        $routes = $index->enabledRoutes($catalogId);
        $sources = [[
            'id' => SourceId::AUTOMATIC,
            'kind' => ModelSourceKind::Automatic->value,
            'label' => 'Automatic',
            'is_available' => true,
            'unavailable_reason' => null,
            'credits_per_message' => null,
        ]];

        $pauses = app(ProviderPauses::class);
        $priceGate = app(PriceGate::class);
        $labels = [];

        foreach ($routes as $route) {
            if (! $route->memberSelectable || ! ModelCatalogResolver::providerIsConfigured($route->provider)) {
                continue;
            }

            $label = $index->memberLabel($route);

            if (isset($labels[$label])) {
                continue;
            }

            $labels[$label] = true;
            $unavailable = match (true) {
                ! $platformAllowed => ModelSourceUnavailable::PolicyNever,
                $pauses->isPaused($route->provider) => ModelSourceUnavailable::Paused,
                ! $priceGate->allowsPlatformCall($route->provider, $route->modelId) => ModelSourceUnavailable::PriceUnverified,
                default => null,
            };

            $sources[] = [
                'id' => SourceId::forRoute($route->id),
                'kind' => ModelSourceKind::Platform->value,
                'label' => $label,
                'is_available' => $unavailable === null,
                'unavailable_reason' => $unavailable?->value,
                'credits_per_message' => $this->meter->estimateChatMessage($route->provider, $route->modelId),
            ];
        }

        // Outside a workspace there is no key to use.
        if ($this->seat === null) {
            return $sources;
        }

        foreach ($connectable as $provider) {
            $route = array_find($routes, fn (RouteData $route): bool => $route->provider === $provider['key']);
            $owned = in_array($provider['key'], $this->ownKeyProviders, true);

            $sources[] = [
                'id' => SourceId::forOwnKey($provider['key']),
                'kind' => ModelSourceKind::OwnKey->value,
                'label' => "Your {$provider['label']} key",
                'is_available' => $owned,
                'unavailable_reason' => $owned ? null : ModelSourceUnavailable::NeedsKey->value,
                'credits_per_message' => $this->meter->estimateChatMessage(ByokProviderRegistrar::PREFIX.'estimate', $route?->modelId),
            ];
        }

        return $sources;
    }

    /**
     * The providers among these that a workspace key can be added for.
     *
     * @param  array<int, string>  $providers
     * @return array<int, array{key: string, label: string}>
     */
    private function connectable(array $providers): array
    {
        return collect($providers)
            ->unique()
            ->filter(fn (string $provider): bool => app(AiProviderSettings::class)->byokEnabled($provider))
            ->map(fn (string $provider): array => ['key' => $provider, 'label' => (string) config("byok.providers.{$provider}.label")])
            ->values()
            ->all();
    }

    /**
     * The workspace's choice for this entry as a source id, and whether it
     * is strict. A choice whose source is no longer listed reads as
     * Automatic, which is also how it is planned.
     *
     * @param  list<array{id: string, kind: string, label: string, is_available: bool, unavailable_reason: ?string, credits_per_message: ?int}>  $sources
     * @return array{0: string, 1: bool}
     */
    private function selected(string $catalogId, array $sources): array
    {
        $preference = $this->seat?->preferenceFor($catalogId);

        if ($preference === null || $preference->isAutomatic()) {
            return [SourceId::AUTOMATIC, false];
        }

        $id = self::sourceIdFor($preference);

        return in_array($id, array_column($sources, 'id'), true) ? [$id, $preference->strict] : [SourceId::AUTOMATIC, false];
    }

    public static function sourceIdFor(SourcePreference $preference): string
    {
        return match ($preference->kind) {
            ModelSourceKind::Platform => SourceId::forRoute((string) $preference->routeId),
            ModelSourceKind::OwnKey => SourceId::forOwnKey((string) $preference->provider),
            ModelSourceKind::Automatic => SourceId::AUTOMATIC,
        };
    }

    private function platformAllowed(bool $covered): bool
    {
        return match ($this->platformUsage) {
            PlatformKeyUsage::Fallback => true,
            PlatformKeyUsage::WhenNoKey => ! $covered,
            PlatformKeyUsage::Never => false,
        };
    }

    private function creditsFor(?ModelRoute $serving): ?int
    {
        return $serving === null ? null : $this->meter->estimateChatMessage(
            $this->ownsKeyFor($serving) ? ByokProviderRegistrar::PREFIX.'estimate' : $serving->execution_provider,
            $serving->execution_model_id,
        );
    }

    private function ownsKeyFor(ModelRoute $route): bool
    {
        return in_array($route->execution_provider, $this->ownKeyProviders, true);
    }
}
