<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unsubscribe Contact from List', 'Unsubscribes a contact from one list (they stay in the account).', ActionEffect::Write)]
class ActiveCampaignUnsubscribeFromListNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->numericId($config, 'list_id', 'The list');
        $contact = $this->contactId($run, $config);

        $this->ac($run, $config, 'POST', '/contactLists', ['contactList' => ['list' => $list, 'contact' => $contact, 'status' => 2]]);

        return ['unsubscribed' => true, 'list_id' => $list, 'contact_id' => $contact];
    }
}
