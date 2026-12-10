<?php

namespace App\Services\Workflows\NodeOptions\Sources;

use Agent1o1\Inference\Access\CatalogIndexRepository;
use Agent1o1\Inference\Enums\ModelSourceUnavailable;
use Agent1o1\Inference\Models\ModelCatalog;
use Agent1o1\Toolbox\Nodes\Options\NodeOption;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsPage;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsQuery;
use Agent1o1\Toolbox\Nodes\Options\OptionsSource;
use Agent1o1\Toolbox\Support\Timezones;
use App\Models\Agents\Agent;
use App\Models\Connectors\ConnectorCredential;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Ai\WorkspaceModelView;
use Illuminate\Database\Eloquent\Builder;

/**
 * Choices read from this app rather than a connected account: the
 * workspace's agents and (visible) workflows, and the public model catalog:
 * the same entries `ModelCatalogController` lists. Also backs the trigger
 * nodes' pickers: connected accounts and timezones.
 */
class WorkspaceOptions implements OptionsSource
{
    private const int PAGE_SIZE = 50;

    public function sources(): array
    {
        return [
            'workspace.agents',
            'workspace.workflows',
            'ai.models',
            'ai.model_sources',
            'workspace.connector_credentials',
            'system.timezones',
        ];
    }

    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage
    {
        return match ($source) {
            'ai.models' => $this->models($query),
            'ai.model_sources' => $this->modelSources($query),
            'workspace.connector_credentials' => $this->connectorCredentials($query),
            'system.timezones' => $this->timezones($query),
            'workspace.agents' => $this->named($query, Agent::query()->where('workspace_id', $query->workspaceId)),
            default => $this->named($query, Workflow::query()->visible()->where('workspace_id', $query->workspaceId)),
        };
    }

    private function models(NodeOptionsQuery $query): NodeOptionsPage
    {
        $models = ModelCatalog::query()
            ->where('is_active', true)
            ->where('is_internal', false)
            ->when($query->search, fn (Builder $models, string $search) => $models->whereLike('display_name', $this->containing($search)))
            ->orderBy('sort_order')
            ->orderBy('display_name')
            ->get(['slug', 'display_name', 'brand']);

        return new NodeOptionsPage($models->map(fn (ModelCatalog $model): NodeOption => new NodeOption(
            $model->slug,
            $model->display_name,
            $model->brand,
        )));
    }

    /**
     * Where the step's chosen model can run, as the model picker lists it:
     * Automatic, the platform's sources under their labels, and the member's
     * own keys. Unavailable ones say why.
     */
    private function modelSources(NodeOptionsQuery $query): NodeOptionsPage
    {
        $slug = $query->config['model_catalog_slug'] ?? null;
        $catalogId = is_string($slug) ? app(CatalogIndexRepository::class)->get()->entryIdForSlug($slug) : null;

        if ($catalogId === null) {
            return new NodeOptionsPage(collect());
        }

        $sources = collect(WorkspaceModelView::forSeat($query->workspaceId, $query->userId)->sources($catalogId))
            ->filter(fn (array $source): bool => $query->matches($source['label']));

        return new NodeOptionsPage($sources->map(fn (array $source): NodeOption => new NodeOption(
            $source['id'],
            $source['label'],
            $source['is_available'] ? null : ModelSourceUnavailable::from((string) $source['unavailable_reason'])->message(),
        ))->values());
    }

    /**
     * The workspace's team accounts plus the member's own personal ones: the
     * same set they could pick on any integration node.
     */
    private function connectorCredentials(NodeOptionsQuery $query): NodeOptionsPage
    {
        $credentials = ConnectorCredential::query()
            ->with('connector:id,name')
            ->where('workspace_id', $query->workspaceId)
            ->visibleTo(User::query()->findOrFail($query->userId))
            ->orderBy('name')
            ->get(['id', 'connector_id', 'name', 'account_label'])
            ->filter(fn (ConnectorCredential $credential): bool => $query->matches($credential->name, (string) $credential->account_label));

        return new NodeOptionsPage($credentials->map(fn (ConnectorCredential $credential): NodeOption => new NodeOption(
            (string) $credential->id,
            $credential->name,
            trim(($credential->connector->name ?? '').' '.($credential->account_label ?? '')) ?: null,
        ))->values());
    }

    private function timezones(NodeOptionsQuery $query): NodeOptionsPage
    {
        return new NodeOptionsPage(collect(Timezones::options())
            ->filter(fn (array $timezone): bool => $query->matches($timezone['label']))
            ->map(fn (array $timezone): NodeOption => new NodeOption($timezone['id'], $timezone['label']))
            ->values());
    }

    /**
     * Alphabetical, offset-paged. Fetches one extra row to know whether
     * there's a next page without a count query.
     *
     * @param  Builder<Agent>|Builder<Workflow>  $records
     */
    private function named(NodeOptionsQuery $query, Builder $records): NodeOptionsPage
    {
        $offset = $query->cursor !== null && ctype_digit($query->cursor) ? (int) $query->cursor : 0;

        $page = $records
            ->when($query->search, fn (Builder $records, string $search) => $records->whereLike('name', $this->containing($search)))
            ->orderBy('name')
            ->orderBy('id')
            ->offset($offset)
            ->limit(self::PAGE_SIZE + 1)
            ->get(['id', 'name', 'description']);

        return new NodeOptionsPage(
            $page->take(self::PAGE_SIZE)->map(fn (Agent|Workflow $record): NodeOption => new NodeOption(
                (string) $record->id,
                $record->name,
                $record->description,
            )),
            $page->count() > self::PAGE_SIZE ? $offset + self::PAGE_SIZE : null,
        );
    }

    /**
     * A LIKE pattern matching `$search` literally: `%` and `_` typed by the
     * member aren't wildcards.
     */
    private function containing(string $search): string
    {
        return '%'.addcslashes($search, '\\%_').'%';
    }
}
