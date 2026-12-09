<?php

namespace Agent1o1\Toolbox\Nodes\Attributes;

use Attribute;

/**
 * Marks the shared base class of an integration's nodes.
 *
 * `key` is the connector key and the nodes' category. Node types start with
 * `typePrefix`, which is the key unless given (`maps_platform` nodes are
 * `google_maps_*`). `name` starts each node's display name.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Integration
{
    public function __construct(
        public string $key,
        public string $name,
        public ?string $typePrefix = null,
    ) {}

    public function typePrefix(): string
    {
        return $this->typePrefix ?? $this->key;
    }
}
