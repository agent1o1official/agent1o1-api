<?php

namespace App\Services\Agents\Tools;

use Agent1o1\Agents\Enums\AgentMessageRole;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Agents\Tools\ToolGroup;
use Agent1o1\Agents\Tools\ToolScope;
use Agent1o1\Agents\Tools\Workspace\ReadToolResultTool;
use Agent1o1\Toolbox\Documents\DocumentRenderer;
use App\Actions\Artifacts\StoreArtifactAction;
use App\Ai\Tools\Workspace\ExportArtifactTool;
use App\Models\Agents\Agent as AppAgent;
use App\Models\Agents\AgentSession as AppAgentSession;

/**
 * Tools that work on the conversation itself, so only when there is one:
 * normally `$run->runnable` for a chat turn, or the explicit session an
 * Agent node's own conversation passes in (`AgentRunner::askInConversation()`).
 * `ExportArtifactTool` files an artifact under it, and `ReadToolResultTool`
 * reads back an earlier tool result in full once there is one.
 */
class ConversationTools implements ToolGroup
{
    public function __construct(
        private readonly StoreArtifactAction $storeArtifact,
        private readonly DocumentRenderer $documentRenderer,
    ) {}

    /**
     * @return array<int, ExportArtifactTool|ReadToolResultTool>
     */
    public function tools(ToolScope $scope): array
    {
        if ($scope->session === null) {
            return [];
        }

        return [
            new ExportArtifactTool(AppAgent::of($scope->agent), AppAgentSession::of($scope->session), $scope->run, $this->storeArtifact, $this->documentRenderer),
            ...($this->hasToolResults($scope->session) ? [new ReadToolResultTool($scope->session)] : []),
        ];
    }

    /**
     * Whether the conversation has an earlier tool result `ReadToolResultTool`
     * could read back: until then the tool would only add to every request.
     */
    private function hasToolResults(AgentSession $session): bool
    {
        return $session->messages()
            ->where('role', AgentMessageRole::Assistant)
            ->whereNotNull('tool_results')
            ->exists();
    }
}
