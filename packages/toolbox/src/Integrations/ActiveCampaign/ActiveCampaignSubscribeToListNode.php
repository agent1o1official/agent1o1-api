<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Subscribe Contact to List', 'Puts a contact on a list as subscribed.', ActionEffect::Write)]
class ActiveCampaignSubscribeToListNode extends AbstractActiveCampaignNode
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

        $this->ac($run, $config, 'POST', '/contactLists', ['contactList' => ['list' => $list, 'contact' => $contact, 'status' => 1]]);

        return ['subscribed' => true, 'list_id' => $list, 'contact_id' => $contact];
    }
}
