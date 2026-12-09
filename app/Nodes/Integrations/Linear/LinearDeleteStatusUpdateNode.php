<?php

namespace App\Nodes\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Project Update', 'Deletes a project status update.', ActionEffect::Destructive)]
class LinearDeleteStatusUpdateNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'update_id' => Field::required(Field::text('Update id', 'The "id" of an update from List Project Updates or Create Project Update.')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'update_id', 'The update id');

        $this->assertSucceeded($this->graphql($run, $config, 'mutation($id: String!) { projectUpdateDelete(id: $id) { success } }', ['id' => $id]), 'projectUpdateDelete', 'delete the project update');

        return ['deleted' => true, 'id' => $id];
    }
}
