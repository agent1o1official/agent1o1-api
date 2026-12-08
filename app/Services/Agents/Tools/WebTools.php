<?php

namespace App\Services\Agents\Tools;

use App\Services\Ai\ModelCatalogResolver;
use Laravel\Ai\AiManager;
use Laravel\Ai\Contracts\Providers\SupportsWebFetch;
use Laravel\Ai\Contracts\Providers\SupportsWebSearch;
use Laravel\Ai\Providers\Tools\WebFetch;
use Laravel\Ai\Providers\Tools\WebSearch;

/**
 * The SDK's provider-native `WebSearch`/`WebFetch`, run by the model
 * provider itself, so they can't be gated per call; fetching is simply off
 * for an agent with `allow_web_fetch` unset.
 *
 * Only offered when every provider in the agent's failover chain runs the
 * tool natively: an unsupported provider (any `openai-compatible` gateway,
 * for one) throws on a provider tool rather than ignoring it, which would
 * fail the whole turn once failover reached it.
 */
class WebTools implements ToolGroup
{
    public function __construct(
        private readonly ModelCatalogResolver $modelCatalog,
        private readonly AiManager $ai,
    ) {}

    /**
     * @return array<int, WebSearch|WebFetch>
     */
    public function tools(ToolScope $scope): array
    {
        [$provider] = $this->modelCatalog->forAgent($scope->agent);

        $providers = collect(is_array($provider) ? array_keys($provider) : [$provider])
            ->map(fn (?string $name) => $this->ai->textProvider($name));

        return array_values(array_filter([
            $providers->every(fn ($instance) => $instance instanceof SupportsWebSearch) ? new WebSearch : null,
            $scope->agent->allow_web_fetch && $providers->every(fn ($instance) => $instance instanceof SupportsWebFetch) ? new WebFetch : null,
        ]));
    }
}
