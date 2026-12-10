<?php

namespace App\Services\Workflows;

use Agent1o1\Inference\ByokProviderRegistrar;
use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\ModelCatalog;
use App\Jobs\Workflows\ProcessWorkflowBuilderMessageJob;
use RuntimeException;

/**
 * Which model a workflow-builder call runs on: the chat turn, the one-shot
 * assist helpers (`WorkflowBuilderAssistant`) and page generation
 * (`GeneratePageJob`) all ask here, so a model the member picked is honoured
 * the same way everywhere.
 *
 * `$preferred` (the member's pick, or for a page the workspace's default
 * model) wins; then the builder's own internal entry
 * (`ProcessWorkflowBuilderMessageJob::MODEL_CATALOG_SLUG`). When neither has
 * an enabled route, `laravel/ai`'s own default provider (`config('ai.default')`)
 * answers, so a fresh install isn't broken by an unseeded catalog. Whichever
 * runs, it runs on the member's own provider key where they have one: see
 * `ByokProviderRegistrar`.
 */
class WorkflowBuilderModel
{
    public function __construct(
        private readonly ModelCatalogResolver $modelCatalog,
        private readonly ByokProviderRegistrar $byok,
    ) {}

    /**
     * `model` is the catalog entry that actually runs: `$preferred` only when
     * it resolved, and null when the default provider answers with no catalog
     * entry behind it.
     *
     * @return array{provider: array<string, string>|null, model: ModelCatalog|null}
     */
    public function resolve(?ModelCatalog $preferred, string $workspaceId, ?string $userId): array
    {
        $slugs = array_unique(array_filter([$preferred?->slug, ProcessWorkflowBuilderMessageJob::MODEL_CATALOG_SLUG]));

        foreach ($slugs as $slug) {
            try {
                $chain = $this->modelCatalog->providerChain($slug);
            } catch (RuntimeException) {
                continue;
            }

            [$provider] = $this->byok->apply($chain, null, $workspaceId, $userId);

            return [
                'provider' => $provider,
                'model' => $preferred?->slug === $slug ? $preferred : ModelCatalog::query()->where('slug', $slug)->first(),
            ];
        }

        return ['provider' => null, 'model' => null];
    }
}
