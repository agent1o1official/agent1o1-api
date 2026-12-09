<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Deal', 'Changes a deal\'s properties. Only what is filled in changes.', ActionEffect::Write)]
class HubSpotUpdateDealNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Deal id', 'The id from a previous step (a number).', '51')),
            'name' => Field::text('Deal name', null, 'Acme annual plan'),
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
        $id = $this->numericId($config, 'record_id', 'The deal');
        $properties = $this->properties($config, ['name' => 'dealname', 'amount' => 'amount', 'pipeline_id' => 'pipeline', 'stage_id' => 'dealstage', 'close_date' => 'closedate', 'owner_id' => 'hubspot_owner_id']);

        if ($properties === []) {
            throw new InvalidArgumentException('Change at least one property.');
        }

        return $this->shapeRecord($this->hubspot($run, $config, 'PATCH', "/crm/v3/objects/deals/{$id}", [], ['properties' => $properties]));
    }
}
