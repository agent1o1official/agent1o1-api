<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Find Contact by Email', 'Finds a contact by email address. Says whether one was found.', ActionEffect::Read)]
class ZohoDeskFindContactNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->deskResponse($run, $config, 'GET', '/contacts/search', ['email' => $this->email($config), 'limit' => 1]);

        if ($response->status() !== 204) {
            $this->assertOk($response);
        }

        $contact = (array) ($response->json('data.0') ?? []);

        return $contact === [] ? ['found' => false] : [...$this->shapeContact($contact), 'found' => true];
    }
}
