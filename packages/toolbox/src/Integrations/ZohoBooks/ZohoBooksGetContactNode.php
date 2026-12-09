<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Contact', 'Reads a customer or vendor. Says whether it exists.', ActionEffect::Read)]
class ZohoBooksGetContactNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'contact_id' => Field::required(Field::text('Contact id', 'An id from a previous step (a long number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'contact_id', 'The contact');
        $response = $this->booksResponse($run, $config, 'GET', "/contacts/{$id}");

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeContact((array) $response->json('contact')), 'found' => true];
    }
}
