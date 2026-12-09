<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Record (any object)', 'Creates a record of any object, standard or custom, from a JSON map of fields.', ActionEffect::External)]
class SalesforceCreateRecordNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::required(Field::dynamic('Object', 'salesforce.objects', null, 'Invoice__c', allowCustom: true)),
            'fields' => Field::required(Field::json('Fields (JSON)', 'By API name, e.g. {"Name": "INV-1001", "Amount__c": 120}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $this->apiName((string) ($config['object'] ?? ''));
        $fields = $this->writeFields($config, []);

        if ($fields === []) {
            throw new InvalidArgumentException('Give at least one field.');
        }

        $created = $this->salesforce($run, $config, 'POST', "/sobjects/{$object}", [], $fields);

        return ['id' => $created['id'] ?? null, 'object' => $object, 'success' => (bool) ($created['success'] ?? false)];
    }
}
