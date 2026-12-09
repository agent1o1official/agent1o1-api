<?php

namespace Agent1o1\Toolbox\Nodes\Attributes;

use Attribute;
use BackedEnum;

/**
 * Describes a node class: the text people read and the effect it has.
 *
 * The type string is worked out from the class name (see `TypeNamer`) unless
 * `type` is given. The display name is the integration's name, a colon and
 * `name` ("Slack: Add Reaction"); a node outside an integration shows `name`
 * as it is. `category` (a string or a backed enum case) is only needed outside
 * an integration, whose key is the category.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Node
{
    public function __construct(
        public string $name,
        public string $description,
        public ?BackedEnum $effect = null,
        public ?string $type = null,
        public string|BackedEnum|null $category = null,
    ) {}
}
