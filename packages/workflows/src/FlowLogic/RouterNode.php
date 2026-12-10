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
 * Evaluates `config.conditions` in order and outputs the first matching
 * branch's `result`, falling back to `'default'`. `GraphAdvancer` (Stage 3)
 * matches each outgoing `WorkflowEdge.condition` against this `result`.
 */
#[Node('Router', 'Branches into one of several named outcomes based on evaluating conditions in order.', ActionEffect::Read, category: NodeCategory::FlowLogic)]
class RouterNode implements DeclaresEffect, HasIcon, NodeContract
{
    use DescribedByAttributes;

    public function icon(): string
    {
        return 'route-01';
    }

    protected function configFields(): array
    {
        return [
            'conditions' => Field::required([
                'type' => 'array',
                'title' => 'Routes',
                'description' => 'Checked top to bottom; the first match picks the branch.',
                'x-widget' => 'list',
                'items' => [
                    'type' => 'object',
                    'required' => ['path', 'operator', 'result'],
                    'properties' => [
                        'path' => Field::text('Value to check', 'A path into the run, e.g. input.status or nodes.fetch.output.total.', 'input.status'),
                        'operator' => Field::select('Condition', ConditionEvaluator::OPERATORS, default: 'equals'),
                        'value' => ['title' => 'Compare to', 'description' => 'Not needed for Is empty, Is not empty, Is true or Is false.', 'x-widget' => 'text'],
                        'result' => Field::text('Branch', 'The branch label this route sends the run down.', 'approved'),
                    ],
                ],
            ]),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        foreach ($config['conditions'] ?? [] as $condition) {
            $actual = Arr::get($context, $condition['path'] ?? '');

            if (ConditionEvaluator::matches($actual, (string) $condition['operator'], $condition['value'] ?? null)) {
                return ['result' => $condition['result']];
            }
        }

        return ['result' => 'default'];
    }
}
