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
use Agent1o1\Toolbox\Support\ConditionEvaluator;
use Illuminate\Support\Arr;

/**
 * A binary gate: `result` is `'passed'`/`'failed'` depending on whether
 * `config.path` matches `config.operator`/`config.value` against `$context`.
 * `GraphAdvancer` routes the non-matching branch to `skipped` via the edge
 * whose `condition` doesn't match this node's `result`.
 */
#[Node('Filter', 'A binary gate: passes or fails based on comparing a context value against a condition.', ActionEffect::Read, category: NodeCategory::FlowLogic)]
class FilterNode implements DeclaresEffect, HasIcon, NodeContract
{
    use DescribedByAttributes;

    public function icon(): string
    {
        return 'filter';
    }

    protected function configFields(): array
    {
        return [
            'path' => Field::required(Field::text('Value to check', 'A path into the run, e.g. input.status or nodes.fetch.output.total.', 'input.status')),
            'operator' => Field::required(Field::select('Condition', ConditionEvaluator::OPERATORS, default: 'equals')),
            'value' => ['title' => 'Compare to', 'description' => 'Not needed for Is empty, Is not empty, Is true or Is false.', 'x-widget' => 'text'],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $actual = Arr::get($context, $config['path'] ?? '');
        $passed = ConditionEvaluator::matches($actual, (string) $config['operator'], $config['value'] ?? null);

        return ['result' => $passed ? 'passed' : 'failed', 'passed' => $passed];
    }
}
