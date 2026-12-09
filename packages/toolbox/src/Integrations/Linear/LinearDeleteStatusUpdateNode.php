<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Project Update', 'Deletes a project status update.', ActionEffect::Destructive)]
class LinearDeleteStatusUpdateNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'update_id' => Field::required(Field::text('Update id', 'The "id" of an update from List Project Updates or Create Project Update.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'update_id', 'The update id');

        $this->assertSucceeded($this->graphql($run, $config, 'mutation($id: String!) { projectUpdateDelete(id: $id) { success } }', ['id' => $id]), 'projectUpdateDelete', 'delete the project update');

        return ['deleted' => true, 'id' => $id];
    }
}
