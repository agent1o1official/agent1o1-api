<?php

namespace App\Services\Assistant\Runtime;

use App\Models\Ai\ModelCatalog;
use App\Models\Assistant\Assistant;
use App\Services\Ai\Access\SourcePreference;
use App\Services\Ai\ByokProviderRegistrar;
use App\Services\Ai\ModelCatalogResolver;
use App\Services\Ai\WorkspaceModels;
use RuntimeException;

/**
 * Which model the assistant runs on, and how big its context window is.
 * The owner's catalog pick wins; then the operator's internal
 * `personal-assistant` entry; then the raw configured provider. Whichever
 * it is runs on the owner's own provider key where they have one, and on
 * the team's keys only when the workspace's policy lets them cover personal
 * assistants: see `ByokProviderRegistrar`. The owner's choice of source
 * ("Runs on") applies to their own pick only, as an agent's does.
 */
class AssistantModel
{
    public function __construct(
        private readonly ModelCatalogResolver $resolver,
        private readonly ByokProviderRegistrar $byok,
        private readonly WorkspaceModels $workspaceModels,
    ) {}

    /**
     * @return array{0: string|array<string, string>, 1: ?string}
     */
    public function for(Assistant $assistant): array
    {
        [$provider, $model, $isOwnersPick] = $this->platformModelFor($assistant);
        $preference = $isOwnersPick ? SourcePreference::fromArray($assistant->model_source) : null;

        return $this->byok->apply($provider, $model, $assistant->workspace_id, $assistant->user_id, personal: true, preference: $preference);
    }

    /**
     * The provider chain and model, and whether they are the owner's own pick.
     *
     * @return array{0: string|array<string, string>, 1: ?string, 2: bool}
     */
    private function platformModelFor(Assistant $assistant): array
    {
        $catalog = $this->catalogFor($assistant);

        if ($catalog !== null) {
            // The owner's pick stops working once the plan no longer
            // includes it; the operator's internal entry is never limited.
            $this->workspaceModels->ensurePlanAllows($assistant->workspace_id, $catalog);

            try {
                return [$this->resolver->providerChain($catalog->slug), null, $catalog->id === $assistant->model_catalog_id];
            } catch (RuntimeException) {
                // No enabled route: fall through to the configured provider.
            }
        }

        return [(string) config('assistant.runtime.provider'), config('assistant.runtime.model'), false];
    }

    public function windowTokens(Assistant $assistant): int
    {
        $window = $this->catalogFor($assistant)?->capabilities['context_window'] ?? null;

        return is_numeric($window) && $window > 0 ? (int) $window : (int) config('assistant.context.default_window_tokens');
    }

    private function catalogFor(Assistant $assistant): ?ModelCatalog
    {
        if ($assistant->model_catalog_id !== null && $assistant->modelCatalog !== null) {
            return $assistant->modelCatalog;
        }

        return ModelCatalog::query()
            ->where('slug', (string) config('assistant.runtime.catalog'))
            ->where('is_active', true)
            ->first();
    }
}
