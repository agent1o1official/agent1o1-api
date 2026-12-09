<?php

namespace Agent1o1\Toolbox\Nodes\Lock;

/**
 * Supplied by the app: every node it can run, as the lock records it.
 *
 * `description` is everything that must stay the same for saved workflows and
 * the editor to keep working (name, schemas, effect, trigger behaviour). Its
 * hash goes in the lock.
 */
interface DescribesNodes
{
    /**
     * @return array<string, array{source: string, name: string, description: array<string, mixed>}>
     */
    public function describeNodes(): array;
}
