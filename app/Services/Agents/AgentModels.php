<?php

namespace App\Services\Agents;

use Agent1o1\Agents\Models\Agent;
use Agent1o1\Inference\ModelCatalogResolver;
use Agent1o1\Inference\Models\ModelCatalog;

/**
 * The models an agent runs on and is graded with. Anything prompting on an
 * agent's behalf asks here rather than reading the agent's model columns
 * directly.
 */
class AgentModels
{
    public function __construct(private readonly ModelCatalogResolver $catalog) {}

    /**
     * The provider/model to prompt `$agent` with: its `provider`/`model`
     * columns, or its catalog entry's failover chain (which carries its own
     * model ids, so `model` is null).
     *
     * @return array{0: string|array<string, string>, 1: ?string}
     */
    public function for(Agent $agent): array
    {
        if ($agent->model_catalog_id === null) {
            return [$agent->provider, $agent->model];
        }

        return [$this->catalog->providerChain($agent->modelCatalog->slug), null];
    }

    /**
     * The context window of `$agent`'s model in tokens, when its catalog
     * entry states one. Null for a raw provider/model (a custom or BYOK
     * model the catalog doesn't describe).
     */
    public function contextWindow(Agent $agent): ?int
    {
        $window = $agent->model_catalog_id !== null ? ($agent->modelCatalog?->capabilities['context_window'] ?? null) : null;

        return is_numeric($window) && $window > 0 ? (int) $window : null;
    }

    /**
     * The provider/model to grade `$agent`'s output with. `$judgeModel` (the
     * agent's evaluation settings `model`) is a deliberate override (grade
     * with a specific model rather than the one that wrote the answer) and
     * always wins. It is a model catalog slug, resolved through that entry's
     * failover chain like an agent's own model; a value that matches no
     * active catalog entry is a raw model id on the agent's own provider,
     * which is how it was stored before catalog entries could be picked.
     * Without an override it's the agent's own `for()` model: the one model
     * it's guaranteed to have access to. That is also what grades when the
     * override names a catalog entry with no enabled route left
     * (deactivated, or retired with no replacement): its slug is not a model
     * id any provider would know.
     *
     * @return array{0: string|array<string, string>, 1: ?string}
     */
    public function forJudging(Agent $agent, ?string $judgeModel): array
    {
        if ($judgeModel === null) {
            return $this->for($agent);
        }

        $chain = $this->catalog->chainFor($judgeModel);

        if ($chain !== []) {
            return [$chain, null];
        }

        return ModelCatalog::query()->where('slug', $judgeModel)->exists()
            ? $this->for($agent)
            : [$agent->provider, $judgeModel];
    }
}
