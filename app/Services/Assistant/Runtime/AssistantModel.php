<?php

namespace App\Services\Assistant\Runtime;

use Agent1o1\Inference\Access\SourcePreference;
use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\Exceptions\ModelNotSetUpException;
use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Inference\WorkspaceModels;
use App\Models\Assistant\Assistant;
use Generator;
use RuntimeException;

/**
 * Which model the assistant runs on, and how big its context window is.
 * Tried in order, each only if something can actually run it:
 *
 *  1. the owner's catalog pick, on their choice of source ("Runs on");
 *  2. the operator's internal `personal-assistant` entry;
 *  3. the raw configured provider (`assistant.runtime.provider`).
 *
 * "Can run" means a key covers it: the platform's, or the owner's own (the
 * team's keys only when the workspace's policy lets them cover personal
 * assistants: see `ByokProviderRegistrar`). A step nothing has a key for is
 * skipped; when none is left, the turn fails with `ModelNotSetUpException`
 * before any provider is called. Other refusals (the owner's pick isn't on
 * the plan, a strict source is down, the workspace runs only on its own
 * keys) are the owner's to see and stop here rather than switch models.
 */
class AssistantModel
{
    public function __construct(
        private readonly ModelCatalogResolver $resolver,
        private readonly ByokProviderRegistrar $byok,
        private readonly WorkspaceModels $workspaceModels,
    ) {}

    /**
     * @return array{0: string|array<string, string|null>|null, 1: ?string}
     *
     * @throws ModelNotSetUpException when nothing in the order has a key
     */
    public function for(Assistant $assistant): array
    {
        $notSetUp = null;

        foreach ($this->candidates($assistant) as [$provider, $model, $preference, $planLimited]) {
            try {
                $resolved = $this->byok->apply($provider, $model, $assistant->workspace_id, $assistant->user_id, personal: true, preference: $preference);
            } catch (ModelNotSetUpException $e) {
                $notSetUp ??= $e;

                continue;
            }

            // Checked once a key covers the pick: upgrading wouldn't make a
            // model nothing has a key for run.
            if ($planLimited !== null) {
                $this->workspaceModels->ensurePlanAllows($assistant->workspace_id, $planLimited);
            }

            return $resolved;
        }

        throw $notSetUp ?? ModelNotSetUpException::forProviders([]);
    }

    public function windowTokens(Assistant $assistant): int
    {
        $window = $this->catalogFor($assistant)?->capabilities['context_window'] ?? null;

        return is_numeric($window) && $window > 0 ? (int) $window : (int) config('assistant.context.default_window_tokens');
    }

    /**
     * The steps of the order, resolved only as far as they are needed.
     *
     * The owner's pick carries itself as the fourth element: it stops
     * working once the plan no longer includes it, while the operator's
     * internal entry and the configured provider are never limited.
     *
     * @return Generator<int, array{0: string|array<string, string>, 1: ?string, 2: ?SourcePreference, 3: ?ModelCatalog}>
     */
    private function candidates(Assistant $assistant): Generator
    {
        $pick = $assistant->model_catalog_id !== null ? $assistant->modelCatalog : null;

        if ($pick !== null && ($chain = $this->chainFor($pick)) !== null) {
            yield [$chain, null, SourcePreference::fromArray($assistant->model_source), $pick];
        }

        $default = $this->internalDefault();

        if ($default !== null && $default->id !== $pick?->id && ($chain = $this->chainFor($default)) !== null) {
            yield [$chain, null, null, null];
        }

        $provider = (string) config('assistant.runtime.provider');

        if ($provider !== '') {
            yield [$provider, config('assistant.runtime.model'), null, null];
        }
    }

    /**
     * @return array<string, string>|null null when the entry has no enabled route
     */
    private function chainFor(ModelCatalog $catalog): ?array
    {
        try {
            return $this->resolver->providerChain($catalog->slug);
        } catch (RuntimeException) {
            return null;
        }
    }

    private function catalogFor(Assistant $assistant): ?ModelCatalog
    {
        if ($assistant->model_catalog_id !== null && $assistant->modelCatalog !== null) {
            return $assistant->modelCatalog;
        }

        return $this->internalDefault();
    }

    private function internalDefault(): ?ModelCatalog
    {
        return ModelCatalog::query()
            ->where('slug', (string) config('assistant.runtime.catalog'))
            ->where('is_active', true)
            ->first();
    }
}
