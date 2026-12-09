<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Record (any object)', 'Changes fields of a record of any object. The fields you leave out keep their values.', ActionEffect::Write)]
class SalesforceUpdateRecordNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::required(Field::dynamic('Object', 'salesforce.objects', null, 'Invoice__c', allowCustom: true)),
            'record_id' => Field::required(Field::text('Record id', 'An id from a previous step.')),
            'fields' => Field::required(Field::json('Fields (JSON)', 'By API name, e.g. {"Status__c": "Paid"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $this->apiName((string) ($config['object'] ?? ''));
        $id = $this->recordId($config);
        $fields = $this->writeFields($config, []);

        if ($fields === []) {
            throw new InvalidArgumentException('Give at least one field.');
        }

        $this->salesforce($run, $config, 'PATCH', "/sobjects/{$object}/{$id}", [], $fields);

        return ['updated' => true, 'id' => $id, 'object' => $object];
    }
}
