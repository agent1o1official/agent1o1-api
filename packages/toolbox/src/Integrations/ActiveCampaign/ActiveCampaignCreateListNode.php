<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Str;

#[Node('Create List', 'Creates a list. ActiveCampaign requires the sender\'s website and a reminder of why people are on it.', ActionEffect::Write)]
class ActiveCampaignCreateListNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Newsletter')),
            'sender_url' => Field::required(Field::text('Website', 'The sender\'s website.', 'https://acme.com')),
            'sender_reminder' => Field::required(Field::text('Permission reminder', 'Why people are on the list.', 'You signed up on our website.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $name = $this->requiredString($config, 'name', 'The name');
        $list = (array) data_get((array) $this->ac($run, $config, 'POST', '/lists', ['list' => [
            'name' => $name,
            'stringid' => Str::slug($name),
            'sender_url' => $this->requiredString($config, 'sender_url', 'The website'),
            'sender_reminder' => $this->requiredString($config, 'sender_reminder', 'The permission reminder'),
        ]]), 'list', []);

        return ['id' => isset($list['id']) ? (int) $list['id'] : null, 'name' => $list['name'] ?? $name];
    }
}
