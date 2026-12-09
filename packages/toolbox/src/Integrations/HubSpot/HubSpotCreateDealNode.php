<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Deal', 'Creates a deal. Properties not in the fields below go in the JSON map.', ActionEffect::External)]
class HubSpotCreateDealNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Deal name', null, 'Acme annual plan')),
            'amount' => Field::text('Amount', 'A number, in the account\'s currency.', '4800'),
            'pipeline_id' => Field::advanced(Field::dynamic('Pipeline', 'hubspot.deal_pipelines', 'Empty uses the default pipeline.', 'Sales')),
            'stage_id' => Field::advanced(Field::dynamic('Stage', 'hubspot.deal_stages', null, 'Appointment scheduled', dependsOn: ['pipeline_id'])),
            'close_date' => Field::advanced(Field::datetime('Expected close')),
            'owner_id' => $this->ownerField(),
            'properties' => $this->extraPropertiesField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $properties = $this->properties($config, ['name' => 'dealname', 'amount' => 'amount', 'pipeline_id' => 'pipeline', 'stage_id' => 'dealstage', 'close_date' => 'closedate', 'owner_id' => 'hubspot_owner_id']);

        if ($properties === []) {
            throw new InvalidArgumentException('Give at least one property for the deal.');
        }

        $record = $this->hubspot($run, $config, 'POST', '/crm/v3/objects/deals', [], ['properties' => $properties]);

        return $this->shapeRecord($record);
    }
}
