<?php

namespace Agent1o1\Workflows\Contracts;

/**
 * What the editor's node catalog says about a node type, which the app keeps:
 * whether a step of that type may be placed in a workflow, and the config
 * schema its fields are checked against.
 */
interface NodeTypes
{
    public function isPlaceable(string $type): bool;

    /**
     * @return array<string, mixed>|null
     */
    public function configSchemaFor(string $type): ?array;
}
