<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Lead', 'Deletes a lead. Pipedrive keeps it for 30 days.', ActionEffect::Destructive)]
class PipedriveDeleteLeadNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Lead id', 'The lead id (a UUID).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->leadId($config);

        $this->pipedrive($run, $config, 'DELETE', "/leads/{$id}");

        return ['deleted' => true, 'id' => $id];
    }
}
