<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Mailing Lists', 'Lists the mailing lists with their sizes.', ActionEffect::Read)]
class MailgunListMailingListsNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $lists = $this->listAll($run, $config, '/v3/lists/pages', [], $this->limit($config, 100), 100);

        return ['lists' => array_map(fn (array $list): array => ['address' => $list['address'] ?? null, 'name' => $list['name'] ?? null, 'description' => $list['description'] ?? null, 'members' => $list['members_count'] ?? null, 'access_level' => $list['access_level'] ?? null, 'created_at' => $list['created_at'] ?? null], $lists), 'count' => count($lists)];
    }
}
