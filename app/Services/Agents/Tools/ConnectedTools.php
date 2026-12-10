<?php

namespace App\Services\Agents\Tools;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\Models\AgentToolBinding;
use Agent1o1\Agents\Tools\ToolGroup;
use Agent1o1\Agents\Tools\ToolScope;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\NodeRegistry;
use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use App\Ai\Tools\Workspace\NodeTool;
use App\Ai\Tools\Workspace\WorkflowTool;
use App\Models\Agents\Agent as AppAgent;
use App\Models\Workflows\Workflow;
use App\Services\Workflows\NodeCatalog;

/**
 * What the agent was connected to: one `NodeTool` per attached node (types
 * no longer in `NodeRegistry`, e.g. a removed custom node, are skipped
 * rather than erroring the whole turn) and one `WorkflowTool` per attached
 * workflow. Every one can change something, so each is gated.
 */
class ConnectedTools implements ToolGroup
{
    public function __construct(
        private readonly NodeRegistry $nodes,
        private readonly NodeCatalog $nodeCatalog,
        private readonly StartWorkflowRunAction $startWorkflowRun,
    ) {}

    /**
     * @return array<int, NodeTool|WorkflowTool>
     */
    public function tools(ToolScope $scope): array
    {
        $nodeTools = $scope->agent->toolBindings()
            ->get()
            ->filter(fn (AgentToolBinding $binding) => $this->nodes->has($binding->node_type))
            ->map(fn (AgentToolBinding $binding) => (new NodeTool($this->nodes->resolve($binding->node_type), $binding, $scope->run))
                ->guardedBy($scope->guard($binding->node_type, ActionToolKind::Node, $binding->approval_policy)));

        $workflowTools = AppAgent::of($scope->agent)->workflows()
            ->with('currentVersion')
            ->get()
            ->map(function (Workflow $workflow) use ($scope): WorkflowTool {
                $tool = new WorkflowTool($workflow, $this->startWorkflowRun, $this->workflowEffect($workflow));

                return $tool->guardedBy($scope->guard($tool->name(), ActionToolKind::Workflow, $this->pivotPolicy($workflow)));
            });

        return [...$nodeTools->values()->all(), ...$workflowTools->values()->all()];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function pivotPolicy(Workflow $workflow): ?array
    {
        $policy = $workflow->getRelationValue('pivot')?->approval_policy;

        return is_string($policy) ? json_decode($policy, true) : $policy;
    }

    /**
     * The strongest effect of any node in the workflow's published graph:
     * running the workflow does everything its nodes do. A workflow with no
     * published graph, or a node that doesn't declare an effect, counts as a
     * write.
     */
    private function workflowEffect(Workflow $workflow): ActionEffect
    {
        $nodes = $workflow->currentVersion?->graph['nodes'] ?? null;

        if ($nodes === null) {
            return ActionEffect::Write;
        }

        $effects = collect($nodes)
            ->reject(fn (array $node): bool => $this->nodeCatalog->isFlowControl((string) ($node['type'] ?? '')))
            ->map(function (array $node): ActionEffect {
                $type = (string) ($node['type'] ?? '');

                if (! $this->nodes->has($type)) {
                    return ActionEffect::Write;
                }

                $instance = $this->nodes->resolve($type);

                return $instance instanceof DeclaresEffect ? $instance->effect($node['config'] ?? []) : ActionEffect::Write;
            });

        return ActionEffect::strongest(...$effects->all());
    }
}
