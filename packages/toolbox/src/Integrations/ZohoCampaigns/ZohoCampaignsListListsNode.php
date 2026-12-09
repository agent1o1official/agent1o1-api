<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Mailing Lists', 'Lists the mailing lists with their subscriber counts, and checks the connection works.', ActionEffect::Read)]
class ZohoCampaignsListListsNode extends AbstractZohoCampaignsNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $lists = $this->listAll($run, $config, 'getmailinglists', 'list_of_details', ['sort' => 'desc'], $this->limit($config, 50));

        return ['lists' => array_map($this->shapeList(...), $lists), 'count' => count($lists)];
    }
}
