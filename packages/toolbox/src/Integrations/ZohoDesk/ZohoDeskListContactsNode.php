<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Contacts', 'Lists the customer contacts, newest first.', ActionEffect::Read)]
class ZohoDeskListContactsNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $contacts = $this->listAll($run, $config, '/contacts', ['sortBy' => '-createdTime'], $this->limit($config, 50));

        return ['contacts' => array_map($this->shapeContact(...), $contacts), 'count' => count($contacts)];
    }
}
