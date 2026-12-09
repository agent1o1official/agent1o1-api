<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Organization', 'Deletes a organization. Pipedrive keeps it for 30 days.', ActionEffect::Destructive)]
class PipedriveDeleteOrganizationNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Organization id', 'The id from a previous step (a number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The organization');

        $this->pipedrive($run, $config, 'DELETE', "/organizations/{$id}");

        return ['deleted' => true, 'id' => $id];
    }
}
