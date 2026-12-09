<?php

namespace App\Nodes\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Record (any object)', 'Deletes a record of any object. Salesforce keeps it in the recycle bin for 15 days.', ActionEffect::Destructive)]
class SalesforceDeleteRecordNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::required(Field::dynamic('Object', 'salesforce.objects', null, 'Lead', allowCustom: true)),
            'record_id' => Field::required(Field::text('Record id', 'An id from a previous step.')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $object = $this->apiName((string) ($config['object'] ?? ''));
        $id = $this->recordId($config);

        $this->salesforce($run, $config, 'DELETE', "/sobjects/{$object}/{$id}");

        return ['deleted' => true, 'id' => $id, 'object' => $object];
    }
}
