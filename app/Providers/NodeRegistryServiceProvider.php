<?php

namespace App\Providers;

use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Lock\DescribesNodes;
use Agent1o1\Toolbox\Nodes\NodeRegistry;
use Agent1o1\Workflows\Contracts\NodeTypes;
use App\Nodes\InputsOutputs\WorkflowInputNode;
use App\Nodes\InputsOutputs\WorkflowOutputNode;
use App\Nodes\TriggersEvents\ManualTriggerNode;
use App\Nodes\TriggersEvents\PollingTriggerNode;
use App\Nodes\TriggersEvents\ScheduleTriggerNode;
use App\Nodes\TriggersEvents\WebhookTriggerNode;
use App\Services\Workflows\NodeCatalog;
use App\Services\Workflows\NodeLockDescriber;
use Illuminate\Support\ServiceProvider;

class NodeRegistryServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The toolbox fills the registry from node discovery. These nodes go
        // in front of the discovered ones, where they always were, because
        // the order is the order the editor's node library lists them in.
        $this->app->extend(NodeRegistry::class, function (NodeRegistry $discovered): NodeRegistry {
            $registry = new NodeRegistry;

            foreach ([...$this->unattributedNodes(), ...$discovered->connectors()] as $type => $class) {
                $registry->register($type, $class);
            }

            return $registry;
        });

        $this->app->singleton(NodeCatalog::class);
        $this->app->bind(NodeTypes::class, NodeCatalog::class);

        $this->app->bind(DescribesNodes::class, NodeLockDescriber::class);
    }

    /**
     * Nodes without a `#[Node]` attribute, so discovery can't find them.
     * Every other node is found by the toolbox's node discovery from its
     * attribute.
     *
     * Types are literals, never read from an instance: `AgentNode` needs
     * `AgentRunner` → `ToolRegistry` → `NodeRegistry`, so building nodes
     * while the registry is being built would recurse forever. Each type
     * here must match its class's own `type()`; `nodes:check` catches a
     * mismatch.
     *
     * @return array<string, class-string<NodeContract>>
     */
    private function unattributedNodes(): array
    {
        return [
            'manual_trigger' => ManualTriggerNode::class,
            'schedule_trigger' => ScheduleTriggerNode::class,
            'webhook_trigger' => WebhookTriggerNode::class,
            'polling_trigger' => PollingTriggerNode::class,
            'workflow_input' => WorkflowInputNode::class,
            'workflow_output' => WorkflowOutputNode::class,
        ];
    }
}
