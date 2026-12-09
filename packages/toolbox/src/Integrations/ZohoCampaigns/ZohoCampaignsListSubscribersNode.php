<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Subscribers', 'Lists the people on a mailing list, newest first, by status.', ActionEffect::Read)]
class ZohoCampaignsListSubscribersNode extends AbstractZohoCampaignsNode
{
    protected function configFields(): array
    {
        return [
            'list_key' => Field::required($this->listField()),
            'status' => Field::advanced(Field::select('Status', ['active' => 'Subscribed', 'unsub' => 'Unsubscribed', 'bounce' => 'Bounced', 'spam' => 'Marked as spam'], null, 'active')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->key($config, 'list_key', 'The mailing list');
        $subscribers = $this->listAll($run, $config, 'getlistsubscribers', 'list_of_details', ['listkey' => $list, 'status' => in_array($config['status'] ?? null, ['active', 'unsub', 'bounce', 'spam'], true) ? $config['status'] : 'active', 'sort' => 'desc'], $this->limit($config, 50));

        return ['subscribers' => array_map(fn (array $subscriber): array => $this->shapeSubscriber($subscriber, $list), $subscribers), 'count' => count($subscribers)];
    }
}
