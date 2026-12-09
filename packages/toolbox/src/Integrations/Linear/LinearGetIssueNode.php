<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Issue', 'Gets one issue by its identifier (ENG-123) or id.', ActionEffect::Read)]
class LinearGetIssueNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'issue' => Field::required(Field::text('Issue', 'The identifier, e.g. ENG-123, or the issue id.', 'ENG-123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $issue = $this->requiredString($config, 'issue', 'The issue');

        $found = $this->graphql($run, $config, 'query($id: String!) { issue(id: $id) { '.self::ISSUE_FIELDS.' } }', ['id' => $issue])['issue'] ?? null;

        return is_array($found) ? $this->shapeIssue($found) : throw new RuntimeException("Linear has no issue \"{$issue}\".");
    }
}
