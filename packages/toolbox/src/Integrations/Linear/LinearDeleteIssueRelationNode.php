<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Issue Relation', 'Removes a relation between two issues.', ActionEffect::Destructive)]
class LinearDeleteIssueRelationNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'relation_id' => Field::required(Field::text('Relation id', 'The "id" of a relation from List Issue Relations.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'relation_id', 'The relation id');

        $this->assertSucceeded($this->graphql($run, $config, 'mutation($id: String!) { issueRelationDelete(id: $id) { success } }', ['id' => $id]), 'issueRelationDelete', 'delete the relation');

        return ['deleted' => true, 'id' => $id];
    }
}
