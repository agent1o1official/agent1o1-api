<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Activity', 'Deletes a activity. Pipedrive keeps it for 30 days.', ActionEffect::Destructive)]
class PipedriveDeleteActivityNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Activity id', 'The id from a previous step (a number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The activity');

        $this->pipedrive($run, $config, 'DELETE', "/activities/{$id}");

        return ['deleted' => true, 'id' => $id];
    }
}
