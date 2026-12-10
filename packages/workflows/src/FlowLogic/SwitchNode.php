<?php

namespace Agent1o1\Workflows\FlowLogic;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresOutputSchema;
use Agent1o1\Toolbox\Nodes\Contracts\HasIcon;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Agent1o1\Toolbox\Support\ConditionEvaluator;
use InvalidArgumentException;

/**
 * One value, many outcomes: compares a single value against a list of cases
 * and sends the run down the branch of the first case that matches, or down
 * `default`. Router is the one for "this, then that, then the other
 * condition"; Switch is the one for "what is the value of this?", such as a
 * status, a plan, a country or a category.
 *
 * `GraphAdvancer` matches each outgoing edge's condition to this node's
 * `result`, exactly as it does for Router.
 */
#[Node('Switch', 'Looks at one value and sends the run down the branch of the first matching case, or down the default branch.', ActionEffect::Read, category: NodeCategory::FlowLogic)]
class SwitchNode implements DeclaresEffect, DeclaresOutputSchema, HasIcon, NodeContract
{
    use DescribedByAttributes;

    private const int MAX_CASES = 100;

    /**
     * How a value is compared to each case.
     *
     * @var array<string, string>
     */
    private const array MATCHES = [
        'equals' => 'Equals the case',
        'contains' => 'Contains the case',
        'starts_with' => 'Starts with the case',
        'ends_with' => 'Ends with the case',
        'in_list' => 'Is one of the case’s values (comma-separated)',
    ];

    public function icon(): string
    {
        return 'git-fork';
    }

    protected function configFields(): array
    {
        return [
            'value' => Field::required(Field::text('Value to check', 'Usually {{ ... }} from an earlier step, e.g. {{ nodes.lead.country }}.', '{{ input.status }}')),
            'cases' => Field::required(Field::keyValue('Cases', 'The value to match on the left and the branch it sends the run down on the right. Checked top to bottom; the first match wins. Give two cases the same branch to send both the same way.')),
            'match' => Field::select('Match', self::MATCHES, null, 'equals'),
            'default_branch' => Field::text('If nothing matches', 'The branch to take when no case matches.', 'default'),
            'ignore_case' => Field::advanced(Field::boolean('Ignore capital letters', null, true)),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'result' => ['title' => 'Branch', 'description' => 'The branch chosen. Connect an edge to each branch name.'],
                'matched' => ['title' => 'Matched', 'description' => 'True when a case matched, false when the default branch was taken.'],
                'case' => ['title' => 'Case', 'description' => 'The case that matched, or empty when none did.'],
                'value' => ['title' => 'Value', 'description' => 'The value that was checked.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $cases = $config['cases'] ?? [];

        if (is_string($cases)) {
            $cases = json_decode($cases, true);
        }

        if (! is_array($cases) || $cases === [] || array_is_list($cases)) {
            throw new InvalidArgumentException('Add at least one case: a value to match and the branch it leads to.');
        }

        if (count($cases) > self::MAX_CASES) {
            throw new InvalidArgumentException('A Switch can have at most '.self::MAX_CASES.' cases.');
        }

        $match = (string) ($config['match'] ?? 'equals');

        if (! isset(self::MATCHES[$match])) {
            throw new InvalidArgumentException("Unsupported match [{$match}].");
        }

        $value = $config['value'] ?? null;
        $ignoreCase = (bool) ($config['ignore_case'] ?? true);
        $default = trim((string) ($config['default_branch'] ?? '')) ?: 'default';
        $actual = is_scalar($value) || $value === null ? $value : json_encode($value);

        foreach ($cases as $case => $branch) {
            $branch = trim((string) $branch);

            if ($branch === '') {
                throw new InvalidArgumentException("The case “{$case}” has no branch to lead to.");
            }

            if ($this->matches($actual, (string) $case, $match, $ignoreCase)) {
                return ['result' => $branch, 'matched' => true, 'case' => (string) $case, 'value' => $value];
            }
        }

        return ['result' => $default, 'matched' => false, 'case' => null, 'value' => $value];
    }

    private function matches(mixed $actual, string $case, string $match, bool $ignoreCase): bool
    {
        // Numbers and numeric text compare by value, so "5" matches 5 and 5.0.
        if ($match === 'equals' && is_numeric($actual) && is_numeric($case)) {
            return (float) $actual === (float) $case;
        }

        if ($ignoreCase && is_string($actual)) {
            $actual = mb_strtolower($actual);
            $case = mb_strtolower($case);
        }

        return ConditionEvaluator::matches($actual, $match, $case);
    }
}
