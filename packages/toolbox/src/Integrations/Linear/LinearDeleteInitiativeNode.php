<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Initiative', 'Deletes an initiative. Its projects stay.', ActionEffect::Destructive)]
class LinearDeleteInitiativeNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'initiative' => Field::required(Field::dynamic('Initiative', 'linear.initiatives', 'Pick an initiative, or give its name or id.', 'Grow EMEA')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->resolveId($run, $config, 'initiative', $this->requiredString($config, 'initiative', 'The initiative'));

        $this->assertSucceeded($this->graphql($run, $config, 'mutation($id: String!) { initiativeDelete(id: $id) { success } }', ['id' => $id]), 'initiativeDelete', 'delete the initiative');

        return ['deleted' => true, 'id' => $id];
    }
}
