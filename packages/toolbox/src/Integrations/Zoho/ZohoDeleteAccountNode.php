<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Account', 'Deletes a account. Zoho keeps it in the recycle bin for 60 days.', ActionEffect::Destructive)]
class ZohoDeleteAccountNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Record id', 'An id from a previous step.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->recordId($config);

        $this->written($this->zoho($run, $config, 'DELETE', '/Accounts', ['ids' => $id]));

        return ['deleted' => true, 'id' => $id, 'module' => 'Accounts'];
    }
}
