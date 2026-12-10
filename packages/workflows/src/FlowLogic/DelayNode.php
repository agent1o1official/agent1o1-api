<?php

namespace Agent1o1\Workflows\FlowLogic;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\HasIcon;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * Implements `NodeContract` (unlike its `FlowLogic` siblings): `execute()`
 * itself does no waiting, it just reports how long to wait. The engine
 * (`WorkflowRunner`) reads `seconds` back off the output and delays the
 * *next* dispatch by that long, rather than blocking a queue worker inside
 * `execute()`.
 */
#[Node('Delay', 'Pauses before the next node runs, for a configured number of seconds.', ActionEffect::Read, category: NodeCategory::FlowLogic)]
class DelayNode implements DeclaresEffect, HasIcon, NodeContract
{
    use DescribedByAttributes;

    /**
     * The longest a step may pause: seven days. Longer waits belong to the
     * Wait node, which resumes on a callback instead of holding a queued job.
     */
    public const int MAX_SECONDS = 604800;

    public function icon(): string
    {
        return 'timer-01';
    }

    protected function configFields(): array
    {
        return [
            'seconds' => Field::required(Field::integer('Wait for (seconds)', 'Up to 7 days (604800 seconds).', 60, 0, self::MAX_SECONDS)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return ['seconds' => min(self::MAX_SECONDS, max(0, (int) ($config['seconds'] ?? 0)))];
    }
}
