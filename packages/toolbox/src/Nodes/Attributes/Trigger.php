<?php

namespace Agent1o1\Toolbox\Nodes\Attributes;

use Attribute;

/**
 * How a reader node acts as a flow trigger: the name and description shown in
 * Triggers & Events, where its items sit in the output (null when the output
 * is the list itself), how often it is polled and whether the list comes
 * newest first.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Trigger
{
    public function __construct(
        public string $name,
        public string $description,
        public ?string $itemsPath = null,
        public int $pollMinutes = 5,
        public bool $newestFirst = false,
    ) {}
}
