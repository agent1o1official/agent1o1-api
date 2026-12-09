<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Issue', 'Deletes an issue. Without "Delete for good" it goes to Linear\'s trash for a while; with it, it is gone at once.', ActionEffect::Destructive)]
class LinearDeleteIssueNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'issue' => Field::required(Field::text('Issue', 'The identifier, e.g. ENG-123, or the issue id.', 'ENG-123')),
            'permanent' => Field::boolean('Delete for good', 'Skip the trash. This cannot be undone.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->issueId($run, $config, $config['issue'] ?? null);

        $data = $this->graphql($run, $config, 'mutation($id: String!, $permanent: Boolean) { issueDelete(id: $id, permanentlyDelete: $permanent) { success } }', ['id' => $id, 'permanent' => ($config['permanent'] ?? false) === true ? true : null]);
        $this->assertSucceeded($data, 'issueDelete', 'delete the issue');

        return ['deleted' => true, 'id' => $id];
    }
}
