<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Contact to Automation', 'Starts a contact on an automation.', ActionEffect::External)]
class ActiveCampaignAddToAutomationNode extends AbstractActiveCampaignNode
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

        $entry = (array) data_get((array) $this->ac($run, $config, 'POST', '/contactAutomations', ['contactAutomation' => ['contact' => $contact, 'automation' => $automation]]), 'contactAutomation', []);

        return ['added' => true, 'automation_id' => $automation, 'contact_id' => $contact, 'entry_id' => isset($entry['id']) ? (int) $entry['id'] : null];
    }
}
