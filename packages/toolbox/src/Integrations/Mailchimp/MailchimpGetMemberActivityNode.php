<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Member Activity', 'Lists what a person did with your emails: opens, clicks, bounces and unsubscribes.', ActionEffect::Read)]
class MailchimpGetMemberActivityNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $activity = array_values(array_filter((array) data_get((array) $this->mailchimp($run, $config, 'GET', $this->memberPath($config).'/activity-feed', query: ['count' => $this->limit($config, 50, 500)]), 'activity', []), 'is_array'));

        return ['activity' => array_map(fn (array $item): array => ['type' => $item['activity_type'] ?? null, 'created_at' => $item['created_at_timestamp'] ?? null, 'title' => $item['title'] ?? null, 'campaign_id' => $item['campaign_id'] ?? null, 'link_url' => $item['link_url'] ?? null], $activity), 'count' => count($activity)];
    }
}
