<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Contact', 'Deletes a contact and their history. This can\'t be undone.', ActionEffect::Destructive)]
class ActiveCampaignDeleteContactNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->contactId($run, $config);

        $this->ac($run, $config, 'DELETE', "/contacts/{$id}");

        return ['deleted' => true, 'contact_id' => $id];
    }
}
