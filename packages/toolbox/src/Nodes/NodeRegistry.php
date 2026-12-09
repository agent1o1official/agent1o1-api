<?php

namespace Agent1o1\Toolbox\Nodes;

use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use InvalidArgumentException;

/**
 * Finds and builds the nodes the platform can run, keyed by type.
 *
 * Built-in nodes are registered at boot: every class node discovery finds,
 * plus any the app registers itself. A workspace's own node (`custom:{id}`)
 * is known by its type but can't be run yet.
 *
 * How a type is shown in the workflow editor (its form, category and catalog
 * entry) is the workflow catalog's job, not this registry's.
 */
class NodeRegistry
{
    private const string CUSTOM_PREFIX = 'custom:';

    /**
     * Built-in node classes, keyed by type.
     *
     * @var array<string, class-string<NodeContract>>
     */
    private array $builtins = [];

    /**
     * Register a built-in node class under its type.
     *
     * @param  class-string<NodeContract>  $class
     */
    public function register(string $type, string $class): void
    {
        $this->builtins[$type] = $class;
    }

    /**
     * Whether resolve() will return an executable node for this type.
     *
     * Custom types answer false until custom node execution exists (Stage 11).
     * Answering true and then throwing from resolve() turned an unbuilt
     * feature into a hard error for every has()-then-resolve() caller: saving
     * a canvas, publishing, testing a node, binding an agent tool. Answering
     * false sends custom types down the path an unknown type already takes:
     * schema checks skip it, ToolRegistry drops the binding, and a run that
     * reaches one fails only that node.
     */
    public function has(string $type): bool
    {
        return ! $this->isCustom($type) && isset($this->builtins[$type]);
    }

    /**
     * Whether this is a workspace's own `custom:{id}` node.
     *
     * A graph may hold one: it saves and publishes, and fails only when a run
     * reaches it, so the rest of the graph can route around it.
     */
    public function isCustom(string $type): bool
    {
        return str_starts_with($type, self::CUSTOM_PREFIX);
    }

    /**
     * Build an executable instance of a built-in node.
     *
     * A fresh instance each call: a node may hold per-execution state.
     *
     * @throws InvalidArgumentException for a custom or unknown type
     */
    public function resolve(string $type): NodeContract
    {
        // These messages are saved on the failing NodeRun and shown to whoever
        // is watching the run, so they're written for people, not developers.
        if ($this->isCustom($type)) {
            throw new InvalidArgumentException("Custom nodes can't be executed yet (type [{$type}]).");
        }

        if (! isset($this->builtins[$type])) {
            throw new InvalidArgumentException("No node is registered for type [{$type}].");
        }

        return app($this->builtins[$type]);
    }

    /**
     * Every built-in node class, keyed by type: what a `tool` step or an
     * agent's tool list can point at.
     *
     * @return array<string, class-string<NodeContract>>
     */
    public function connectors(): array
    {
        return $this->builtins;
    }
}
