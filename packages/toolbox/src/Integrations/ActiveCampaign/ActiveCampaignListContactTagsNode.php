<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Contact Tags', 'Lists the tags a contact has.', ActionEffect::Read)]
class ActiveCampaignListContactTagsNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $contact = $this->contactId($run, $config);
        $links = array_values(array_filter((array) data_get((array) $this->ac($run, $config, 'GET', "/contacts/{$contact}/contactTags"), 'contactTags', []), 'is_array'));
        $tags = [];

        foreach ($links as $link) {
            $tag = (array) data_get((array) $this->ac($run, $config, 'GET', '/tags/'.(int) $link['tag']), 'tag', []);
            $tags[] = ['id' => (int) $link['tag'], 'name' => $tag['tag'] ?? null];
        }

        return ['tags' => $tags, 'count' => count($tags)];
    }
}
