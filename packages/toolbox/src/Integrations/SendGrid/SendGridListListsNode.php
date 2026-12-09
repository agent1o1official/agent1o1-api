<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Lists', 'Lists the marketing lists with their sizes.', ActionEffect::Read)]
class SendGridListListsNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->sendgrid($run, $config, 'GET', '/marketing/lists', query: ['page_size' => $this->limit($config, 100, 1000)]);
        $lists = array_map(fn (array $list): array => ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'contacts' => $list['contact_count'] ?? null], array_values(array_filter((array) ($found['result'] ?? []), 'is_array')));

        return ['lists' => $lists, 'count' => count($lists)];
    }
}
