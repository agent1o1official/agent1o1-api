<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Contact from Automation', 'Takes a contact out of an automation they are in.', ActionEffect::Write)]
class ActiveCampaignRemoveFromAutomationNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'automation_id' => Field::required(Field::dynamic('Automation', 'activecampaign.automations', 'Pick an automation.', 'Welcome series', type: 'integer')),
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $automation = $this->numericId($config, 'automation_id', 'The automation');
        $contact = $this->contactId($run, $config);
        $entries = array_values(array_filter((array) data_get((array) $this->ac($run, $config, 'GET', '/contactAutomations', query: ['filters[contact]' => $contact, 'filters[seriesid]' => $automation]), 'contactAutomations', []), 'is_array'));

        if ($entries === []) {
            return ['removed' => false, 'automation_id' => $automation, 'contact_id' => $contact, 'reason' => 'The contact is not in this automation.'];
        }

        foreach ($entries as $entry) {
            $this->ac($run, $config, 'DELETE', '/contactAutomations/'.(int) $entry['id']);
        }

        return ['removed' => true, 'automation_id' => $automation, 'contact_id' => $contact];
    }
}
