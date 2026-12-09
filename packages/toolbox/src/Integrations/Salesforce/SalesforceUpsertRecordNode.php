<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create or Update Record by External Id', 'Updates the record whose external id field has this value, or creates it. Safe to run twice.', ActionEffect::Write)]
class SalesforceUpsertRecordNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::required(Field::dynamic('Object', 'salesforce.objects', null, 'Account', allowCustom: true)),
            'external_field' => Field::required(Field::text('External id field', 'An API name flagged as an external id, e.g. External_Id__c.')),
            'external_value' => Field::required(Field::text('External id value')),
            'fields' => Field::required(Field::json('Fields (JSON)', 'By API name. Do not repeat the external id field.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $this->apiName((string) ($config['object'] ?? ''));
        $field = $this->apiName((string) ($config['external_field'] ?? ''), 'The external id field');
        $value = $this->requiredString($config, 'external_value', 'The external id value');
        $fields = $this->writeFields($config, []);

        if ($fields === []) {
            throw new InvalidArgumentException('Give at least one field.');
        }

        $response = $this->salesforceResponse($run, $config, 'PATCH', "/sobjects/{$object}/{$field}/".rawurlencode($value), [], $fields);
        $this->assertOk($response);

        return ['created' => $response->status() === 201, 'id' => $response->json('id'), 'object' => $object];
    }
}
