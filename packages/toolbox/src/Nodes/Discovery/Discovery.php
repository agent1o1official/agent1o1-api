<?php

namespace Agent1o1\Toolbox\Nodes\Discovery;

use Agent1o1\Toolbox\Nodes\Metadata\NodeMetadata;

/**
 * What one scan found: the nodes, the integration classes, and the classes
 * that implement each configured interface.
 */
final readonly class Discovery
{
    /**
     * @param  array<string, NodeMetadata>  $nodes  keyed and sorted by type
     * @param  array<string, class-string>  $integrations  integration key => class carrying #[Integration]
     * @param  array<class-string, list<class-string>>  $implementations  interface => concrete classes, sorted by name
     */
    public function __construct(
        public array $nodes,
        public array $integrations,
        public array $implementations,
    ) {}

    /**
     * @return array{nodes: array<string, array<string, mixed>>, integrations: array<string, class-string>, implementations: array<class-string, list<class-string>>}
     */
    public function toArray(): array
    {
        return [
            'nodes' => array_map(fn (NodeMetadata $metadata): array => $metadata->toArray(), $this->nodes),
            'integrations' => $this->integrations,
            'implementations' => $this->implementations,
        ];
    }

    /**
     * Rebuilds a cached scan and seeds the metadata cache with its nodes.
     *
     * @param  array{nodes: array<string, array<string, mixed>>, integrations: array<string, class-string>, implementations: array<class-string, list<class-string>>}  $data
     */
    public static function fromArray(array $data): self
    {
        $nodes = array_map(function (array $node): NodeMetadata {
            $metadata = NodeMetadata::fromArray($node);
            NodeMetadata::remember($metadata);

            return $metadata;
        }, $data['nodes']);

        return new self($nodes, $data['integrations'], $data['implementations']);
    }
}
