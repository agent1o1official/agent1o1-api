<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Tags', 'Lists the account\'s tags, optionally matching a search.', ActionEffect::Read)]
class ActiveCampaignListTagsNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'search' => Field::text('Name contains'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tags = $this->listAll($run, $config, '/tags', 'tags', ['search' => filled($config['search'] ?? null) ? (string) $config['search'] : null], 1000);

        return ['tags' => array_map(fn (array $tag): array => ['id' => (int) $tag['id'], 'name' => $tag['tag'] ?? null, 'type' => $tag['tagType'] ?? null, 'contact_count' => isset($tag['subscriber_count']) ? (int) $tag['subscriber_count'] : null], $tags), 'count' => count($tags)];
    }
}
