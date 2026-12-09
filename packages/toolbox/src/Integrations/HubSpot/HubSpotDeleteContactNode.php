<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Contact', 'Deletes a contact. HubSpot keeps it in the recycling bin for 90 days.', ActionEffect::Destructive)]
class HubSpotDeleteContactNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Contact id', 'The id from a previous step (a number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The contact');

        $this->hubspot($run, $config, 'DELETE', "/crm/v3/objects/contacts/{$id}");

        return ['deleted' => true, 'id' => $id];
    }
}
