<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Initiative', 'Gets one initiative, with the projects linked to it.', ActionEffect::Read)]
class LinearGetInitiativeNode extends AbstractLinearNode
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

        $initiative = $this->graphql($run, $config, 'query($id: String!) { initiative(id: $id) { '.self::INITIATIVE_FIELDS.' } }', ['id' => $id])['initiative'] ?? null;

        return is_array($initiative) ? $this->shapeInitiative($initiative) : throw new RuntimeException('Linear has no such initiative.');
    }
}
