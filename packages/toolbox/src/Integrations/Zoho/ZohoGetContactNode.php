<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Contact', 'Reads a contact by id. Says whether it exists.', ActionEffect::Read)]
class ZohoGetContactNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Record id', 'An id from a previous step.')),
            'read_fields' => Field::advanced(Field::list('More fields to read', 'API names, one per row.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->recordId($config);
        $response = $this->zohoResponse($run, $config, 'GET', "/Contacts/{$id}", ['fields' => implode(',', $this->selectFields($config, self::MODULES['Contacts']))]);

        if (in_array($response->status(), [204, 404], true)) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return [...$this->shapeRecord((array) ($response->json('data.0') ?? [])), 'found' => true];
    }
}
