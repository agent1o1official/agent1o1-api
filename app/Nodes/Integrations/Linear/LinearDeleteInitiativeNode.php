<?php

namespace App\Nodes\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Initiative', 'Deletes an initiative. Its projects stay.', ActionEffect::Destructive)]
class LinearDeleteInitiativeNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'initiative' => Field::required(Field::dynamic('Initiative', 'linear.initiatives', 'Pick an initiative, or give its name or id.', 'Grow EMEA')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->resolveId($run, $config, 'initiative', $this->requiredString($config, 'initiative', 'The initiative'));

        $this->assertSucceeded($this->graphql($run, $config, 'mutation($id: String!) { initiativeDelete(id: $id) { success } }', ['id' => $id]), 'initiativeDelete', 'delete the initiative');

        return ['deleted' => true, 'id' => $id];
    }
}
