<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Tag from Contact', 'Takes a tag off a contact.', ActionEffect::Write)]
class ActiveCampaignRemoveTagNode extends AbstractActiveCampaignNode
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
        $links = array_values(array_filter((array) data_get((array) $this->ac($run, $config, 'GET', "/contacts/{$contact}/contactTags"), 'contactTags', []), 'is_array'));
        $link = collect($links)->first(fn (array $item): bool => (int) ($item['tag'] ?? 0) === $tag);

        if ($link === null) {
            return ['untagged' => false, 'tag_id' => $tag, 'contact_id' => $contact, 'reason' => 'The contact does not have this tag.'];
        }

        $this->ac($run, $config, 'DELETE', '/contactTags/'.(int) $link['id']);

        return ['untagged' => true, 'tag_id' => $tag, 'contact_id' => $contact];
    }
}
