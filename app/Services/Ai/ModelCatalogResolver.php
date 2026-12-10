<?php

namespace App\Services\Ai;

use App\Models\Ai\ModelCatalog;
use App\Services\Ai\Access\CatalogIndexRepository;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Turns a public `ModelCatalog` slug into the ordered `provider => model`
 * array `laravel/ai` accepts as its `provider:` argument for automatic
 * failover (see the SDK's "Failover" docs): the one place a catalog
 * selection becomes a real execution backend. Callers (`AgentRunner`,
 * `Nodes\AiAutomation\AskAiNode`) never see individual `ModelRoute` rows,
 * only this resolved chain, so the SDK's own retry/backoff handles a
 * transient failure on the primary backend without any custom router.
 */
class ModelCatalogResolver
{
    private const int CACHE_TTL_SECONDS = 300;

    /**
     * How many replacements deep a retired model is followed (A retired for
     * B, B retired for C), so a cycle can never loop.
     */
    private const int MAX_REPLACEMENT_HOPS = 3;

    /**
     * Whether `$provider` can actually serve requests here: it's defined in
     * `config/ai.php` (or is one of the operator's endpoints), has an API key
     * (Ollama runs locally without one), and the operator has not paused it.
     * `$ignoringPause` answers the first part only: whether it *would* run.
     */
    public static function providerIsConfigured(string $provider, bool $ignoringPause = false): bool
    {
        if (! $ignoringPause && app(ProviderPauses::class)->isPaused($provider)) {
            return false;
        }

        app(OperatorEndpoints::class)->ensureRegistered($provider);

        $config = config("ai.providers.{$provider}");

        return is_array($config) && (filled($config['key'] ?? null) || ($config['driver'] ?? null) === 'ollama');
    }

    /**
     * @return array<string, string> provider (a `Lab` value or custom
     *                               `openai-compatible` config key) => model id, ordered by priority
     */
    public function providerChain(string $catalogSlug): array
    {
        $chain = $this->chainFor($catalogSlug);

        if ($chain === []) {
            throw new RuntimeException("Model catalog entry [{$catalogSlug}] has no enabled execution route.");
        }

        return $chain;
    }

    /**
     * `providerChain()`, but empty instead of throwing when no active entry
     * with an enabled route answers to the slug (a raw model id, or a model
     * retired with no replacement).
     *
     * @return array<string, string>
     */
    public function chainFor(string $catalogSlug): array
    {
        $chain = Cache::remember(
            $this->cacheKey($catalogSlug),
            self::CACHE_TTL_SECONDS,
            fn () => $this->resolve($catalogSlug),
        );

        $this->registerEndpoints($chain);

        return $chain;
    }

    /**
     * Invalidates the cached chain for a catalog entry: call after
     * changing its routes (enabling/disabling, reordering, adding a
     * backend) so the next resolution reflects the change immediately
     * rather than waiting out the cache TTL.
     */
    public function forget(string $catalogSlug): void
    {
        Cache::forget($this->cacheKey($catalogSlug));

        // Route order can change without a model event (a reorder is one query per route).
        app(CatalogIndexRepository::class)->bump();
    }

    /**
     * `forget()` for a model and everything whose chain runs through it: its
     * own replacement, and every model that names it as one. Call after any
     * change to the model or its routes.
     */
    public function forgetAll(ModelCatalog $model): void
    {
        $this->forget($model->slug);

        if ($model->replacement_slug !== null) {
            $this->forget($model->replacement_slug);
        }

        ModelCatalog::query()->where('replacement_slug', $model->slug)->pluck('slug')
            ->each(fn (string $slug) => $this->forget($slug));
    }

    /**
     * A chain may name one of the operator's own endpoints, which has to be
     * a registered provider before the SDK is asked to use it.
     *
     * @param  array<string, string>  $chain
     */
    private function registerEndpoints(array $chain): void
    {
        foreach (array_keys($chain) as $provider) {
            app(OperatorEndpoints::class)->ensureRegistered($provider);
        }
    }

    /**
     * The enabled routes of an active entry. A retired entry (switched off, or
     * past its `retires_at`) that names a replacement hands over to it, so
     * anything still holding the old slug (a workflow's Ask AI node, a judge
     * setting) keeps working instead of failing the day a model is retired.
     *
     * @return array<string, string>
     */
    private function resolve(string $catalogSlug, int $depth = 0): array
    {
        $catalog = ModelCatalog::query()->where('slug', $catalogSlug)->first();

        if ($catalog === null) {
            return [];
        }

        if ($catalog->hasHandedOver() && $depth < self::MAX_REPLACEMENT_HOPS) {
            return $this->resolve($catalog->replacement_slug, $depth + 1);
        }

        if (! $catalog->is_active) {
            return [];
        }

        return $catalog->routes()
            ->where('is_enabled', true)
            ->orderBy('priority')
            ->pluck('execution_model_id', 'execution_provider')
            ->all();
    }

    private function cacheKey(string $catalogSlug): string
    {
        return "model-catalog-chain:{$catalogSlug}";
    }
}
