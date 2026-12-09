<?php

namespace Agent1o1\Toolbox\Nodes\Concerns;

use Agent1o1\Toolbox\Nodes\Metadata\NodeMetadata;
use LogicException;

/**
 * Answers a node's type, name, description and category from its #[Node]
 * attribute (and its integration's #[Integration]), so the node class only
 * holds what is particular to it.
 */
trait ReadsNodeAttributes
{
    public function type(): string
    {
        return $this->nodeMetadata()->type;
    }

    public function name(): string
    {
        return $this->nodeMetadata()->displayName();
    }

    public function description(): string
    {
        return $this->nodeMetadata()->description;
    }

    public function category(): string
    {
        return $this->nodeMetadata()->category
            ?? throw new LogicException('['.static::class.'] has no category: give #[Node] a category or put it in an #[Integration].');
    }

    protected function nodeMetadata(): NodeMetadata
    {
        return NodeMetadata::for(static::class);
    }
}
