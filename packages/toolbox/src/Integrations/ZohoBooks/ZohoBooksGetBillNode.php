<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Bill', 'Reads a bill. Says whether it exists.', ActionEffect::Read)]
class ZohoBooksGetBillNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'bill_id' => Field::required(Field::text('Bill id', 'An id from a previous step (a long number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'bill_id', 'The bill');
        $response = $this->booksResponse($run, $config, 'GET', "/bills/{$id}");

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeBill((array) $response->json('bill')), 'found' => true];
    }
}
