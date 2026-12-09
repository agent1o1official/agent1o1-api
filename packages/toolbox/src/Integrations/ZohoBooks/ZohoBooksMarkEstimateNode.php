<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Mark Estimate Accepted or Declined', 'Marks an estimate as sent, accepted or declined.', ActionEffect::Write)]
class ZohoBooksMarkEstimateNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'estimate_id' => Field::required(Field::text('Estimate id', 'An id from a previous step (a long number).')),
            'status' => Field::required(Field::select('Mark as', ['sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined'], null, 'accepted')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'estimate_id', 'The estimate');
        $status = in_array($config['status'] ?? null, ['sent', 'accepted', 'declined'], true) ? $config['status'] : 'accepted';

        $this->books($run, $config, 'POST', "/estimates/{$id}/status/{$status}");

        return ['id' => $id, 'status' => $status];
    }
}
