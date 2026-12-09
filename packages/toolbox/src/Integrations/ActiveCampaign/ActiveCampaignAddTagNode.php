<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Tag to Contact', 'Puts a tag on a contact, which can start automations that wait for it.', ActionEffect::Write)]
class ActiveCampaignAddTagNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'tag_id' => Field::required(Field::dynamic('Tag', 'activecampaign.tags', 'Pick a tag.', 'customer', type: 'integer')),
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tag = $this->numericId($config, 'tag_id', 'The tag');
        $contact = $this->contactId($run, $config);

        $this->ac($run, $config, 'POST', '/contactTags', ['contactTag' => ['contact' => $contact, 'tag' => $tag]]);

        return ['tagged' => true, 'tag_id' => $tag, 'contact_id' => $contact];
    }
}
