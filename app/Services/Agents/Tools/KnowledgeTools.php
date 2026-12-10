<?php

namespace App\Services\Agents\Tools;

use Agent1o1\Agents\Models\DocumentEmbedding;
use App\Ai\Tools\Knowledge\ReadKnowledgeDocumentTool;
use App\Ai\Tools\Knowledge\SearchKnowledgeTool;
use App\Services\Agents\KnowledgeBase;

/**
 * `SearchKnowledgeTool`/`ReadKnowledgeDocumentTool`, scoped to what this
 * agent may actually search: its explicitly attached
 * `AgentKnowledgeCollection`s, plus its own exported artifacts (always
 * implicitly searchable: see `Agent::artifactKnowledgeCollection()`). An
 * agent with neither falls back to every collection in the workspace, the
 * zero-config behavior this had before per-agent attachment existed.
 */
class KnowledgeTools implements ToolGroup
{
    public function __construct(private readonly KnowledgeBase $knowledgeBase) {}

    /**
     * @return array<int, SearchKnowledgeTool|ReadKnowledgeDocumentTool>
     */
    public function tools(ToolScope $scope): array
    {
        $agent = $scope->agent;
        $attached = $agent->knowledgeCollections()->pluck('collection')->all();

        $artifactCollection = $agent->artifactKnowledgeCollection();
        $hasOwnArtifactChunks = DocumentEmbedding::query()
            ->shared()
            ->where('workspace_id', $agent->workspace_id)
            ->where('collection', $artifactCollection)
            ->exists();

        $scoped = $hasOwnArtifactChunks ? [...$attached, $artifactCollection] : $attached;

        $collection = match (true) {
            $scoped !== [] => $scoped,
            DocumentEmbedding::query()->shared()->where('workspace_id', $agent->workspace_id)->exists() => null,
            default => false,
        };

        if ($collection === false) {
            return [];
        }

        return [
            new SearchKnowledgeTool($agent->workspace_id, $this->knowledgeBase, $collection),
            new ReadKnowledgeDocumentTool($agent->workspace_id, $this->knowledgeBase, $collection),
        ];
    }
}
