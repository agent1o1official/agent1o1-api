<?php

namespace App\Services\SuperAdmin\Models\Discovery;

use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\ModelPrices;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\Models\ModelRoute;
use App\Models\Ai\AiCallEvent;
use App\Models\SuperAdmin\SuperAdminAuditLog;
use App\Services\Ai\Operations\ModelMargins;
use App\Services\Billing\CreditMeter;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * How each recently launched model is doing in its first week: calls,
 * success rate, how many workspaces tried it, speed, what it cost, and what
 * it earned at the least profitable plan's credit value. A model's launch is
 * the first time its catalog entry was switched on (from the audit log).
 *
 * Cost is the provider cost the call ledger recorded (nothing for a call on
 * a workspace's own key: the workspace pays its provider). Revenue is an
 * estimate: the credits a call of the week's average size is billed at the
 * route's current price, times the calls. A call on a workspace's own key
 * still earns its (own-key) orchestration fee and compute.
 */
class ModelLaunchReport
{
    public const int FIRST_WEEK_DAYS = 7;

    public function __construct(
        private readonly ModelPrices $prices,
        private readonly CreditMeter $meter,
        private readonly ModelMargins $margins,
    ) {}

    /**
     * Models switched on in the last `$days` days, newest launch first.
     *
     * @return list<array<string, mixed>>
     */
    public function recent(int $days = 30): array
    {
        $launches = $this->launchTimes(now()->subDays(max(1, $days)));

        if ($launches === []) {
            return [];
        }

        $earning = $this->margins->lowestEarning();

        return ModelCatalog::query()
            ->with('routes')
            ->whereKey(array_keys($launches))
            ->get()
            ->map(fn (ModelCatalog $model): array => $this->forModel($model, Carbon::parse($launches[$model->id]), $earning))
            ->sortByDesc('launched_at')
            ->values()
            ->all();
    }

    /**
     * When each catalog entry was first switched on, for those switched on since `$since`.
     *
     * @return array<string, string> catalog id => ISO 8601 time
     */
    private function launchTimes(CarbonInterface $since): array
    {
        $first = SuperAdminAuditLog::query()
            ->whereIn('action', ['models.updated', 'models.created'])
            ->where('subject_type', 'model_catalog')
            ->orderBy('created_at')
            ->get(['subject_id', 'after', 'created_at'])
            ->filter(fn (SuperAdminAuditLog $entry): bool => ($entry->after['is_active'] ?? null) === true)
            ->groupBy('subject_id')
            ->map(fn (Collection $entries) => $entries->first()->created_at);

        return $first
            ->filter(fn (CarbonInterface $at): bool => $at->gte($since))
            ->map(fn (CarbonInterface $at): string => $at->toIso8601String())
            ->all();
    }

    /**
     * @param  array{plan: string, interval: string, usd_per_credit: float}|null  $earning
     * @return array<string, mixed>
     */
    private function forModel(ModelCatalog $model, CarbonInterface $launchedAt, ?array $earning): array
    {
        $windowEnd = $launchedAt->copy()->addDays(self::FIRST_WEEK_DAYS);
        $day = min(self::FIRST_WEEK_DAYS, (int) floor($launchedAt->diffInDays(now())) + 1);
        $until = $windowEnd->isFuture() ? now() : $windowEnd;
        $routes = $model->routes->map(fn (ModelRoute $route): array => [$route->execution_provider, $route->execution_model_id])->all();

        $events = $this->events($routes, $launchedAt, $until);

        $calls = $events->count();
        $failed = $events->where('status', AiCallEvent::STATUS_FAILED)->count();
        $ok = $events->where('status', AiCallEvent::STATUS_OK);
        $latencies = $ok->pluck('latency_ms')->filter()->sort()->values();
        $platform = $ok->where('is_byok', false);
        $cost = round((float) $platform->sum('provider_cost_usd'), 6);
        [$credits, $revenue] = $this->revenue($ok, $earning);
        $margin = $revenue === null ? null : round($revenue - $cost, 6);
        $successRate = $calls === 0 ? null : round(($calls - $failed) / $calls, 4);

        return [
            'id' => $model->id,
            'slug' => $model->slug,
            'display_name' => $model->display_name,
            'brand' => $model->brand,
            'is_active' => $model->is_active,
            'launched_at' => $launchedAt->toIso8601String(),
            'day' => $day,
            'complete' => ! $windowEnd->isFuture(),
            'calls' => $calls,
            'own_key_calls' => $ok->where('is_byok', true)->count(),
            'failed' => $failed,
            'success_rate' => $successRate,
            'workspaces' => $events->pluck('workspace_id')->filter()->unique()->count(),
            'latency_ms' => ['p50' => $this->percentile($latencies, 0.5), 'p95' => $this->percentile($latencies, 0.95)],
            'cost_usd' => $cost,
            'credits' => $credits,
            'revenue_usd' => $revenue,
            'margin_usd' => $margin,
            'margin_pct' => $revenue !== null && $revenue > 0 ? round($margin / $revenue, 4) : null,
            'earning_basis' => $earning === null ? null : ['plan' => $earning['plan'], 'interval' => $earning['interval']],
            'daily' => $this->daily($events, $launchedAt, $day),
            'verdict' => match (true) {
                $calls === 0 => 'no_traffic',
                $successRate < 0.95 => 'failing',
                $margin !== null && $margin < 0 => 'loss',
                $revenue !== null && $revenue > 0 && $margin / $revenue < ModelMargins::THIN_MARGIN => 'thin',
                $revenue === null && $ok->isNotEmpty() => 'unpriced',
                default => 'healthy',
            },
        ];
    }

    /**
     * The calls of the window on any of the entry's routes: on the platform's
     * key (logged under the provider's name) and on a workspace's own key
     * (logged as `byok-{credential}`, standing in for that provider). Each
     * event's `provider` is set to the route's provider.
     *
     * @param  list<array{0: string, 1: string}>  $routes
     * @return Collection<int, AiCallEvent>
     */
    private function events(array $routes, CarbonInterface $from, CarbonInterface $until): Collection
    {
        if ($routes === []) {
            return collect();
        }

        $wanted = collect($routes)->mapWithKeys(fn (array $route): array => ["{$route[0]}\n{$route[1]}" => true]);

        return AiCallEvent::query()
            ->where('occurred_at', '>=', $from)
            ->where('occurred_at', '<', $until)
            ->whereIn('model', array_values(array_unique(array_column($routes, 1))))
            ->where(fn ($query) => $query->whereIn('provider', array_values(array_unique(array_column($routes, 0))))->orWhere('is_byok', true))
            ->get(['occurred_at', 'workspace_id', 'provider', 'model', 'is_byok', 'status', 'latency_ms', 'input_tokens', 'output_tokens', 'provider_cost_usd'])
            ->map(function (AiCallEvent $event): AiCallEvent {
                if ($event->is_byok) {
                    $event->provider = (string) ByokProviderRegistrar::underlyingProvider($event->provider);
                }

                return $event;
            })
            ->filter(fn (AiCallEvent $event): bool => $wanted->has("{$event->provider}\n{$event->model}"))
            ->values();
    }

    /**
     * Credits billed and what they earn at the least profitable plan,
     * priced per route (and whose key) at the week's average call size.
     * Null when a route used has no price.
     *
     * @param  Collection<int, AiCallEvent>  $calls
     * @param  array{plan: string, interval: string, usd_per_credit: float}|null  $earning
     * @return array{0: int|null, 1: float|null}
     */
    private function revenue(Collection $calls, ?array $earning): array
    {
        if ($calls->isEmpty()) {
            return [0, 0.0];
        }

        $credits = 0;

        foreach ($calls->groupBy(fn (AiCallEvent $event): string => $event->provider."\n".$event->model."\n".($event->is_byok ? 1 : 0)) as $key => $group) {
            [$provider, $modelId, $ownKey] = explode("\n", $key, 3);
            $price = $this->prices->for($provider, $modelId);

            if ($price === null) {
                return [null, null];
            }

            $perCall = $this->meter->estimateCallAt($price, (int) round($group->avg('input_tokens')), (int) round($group->avg('output_tokens')), $ownKey === '1');
            $credits += $perCall * $group->count();
        }

        return [$credits, $earning === null ? null : round($credits * $earning['usd_per_credit'], 6)];
    }

    /**
     * Calls per day of the first week so far, day 1 first (days still to
     * come are left out, so a week in progress does not look like a drop).
     *
     * @param  Collection<int, AiCallEvent>  $events
     * @return list<array{day: int, date: string, calls: int}>
     */
    private function daily(Collection $events, CarbonInterface $launchedAt, int $days): array
    {
        $byDay = $events->countBy(fn (AiCallEvent $event): int => (int) floor($launchedAt->diffInDays($event->occurred_at)));

        return array_map(fn (int $day): array => [
            'day' => $day + 1,
            'date' => $launchedAt->copy()->addDays($day)->toDateString(),
            'calls' => (int) ($byDay[$day] ?? 0),
        ], range(0, max(1, $days) - 1));
    }

    /**
     * @param  Collection<int, int>  $sorted
     */
    private function percentile(Collection $sorted, float $percentile): ?int
    {
        if ($sorted->isEmpty()) {
            return null;
        }

        return (int) $sorted[(int) min($sorted->count() - 1, floor($percentile * ($sorted->count() - 1) + 0.5))];
    }
}
