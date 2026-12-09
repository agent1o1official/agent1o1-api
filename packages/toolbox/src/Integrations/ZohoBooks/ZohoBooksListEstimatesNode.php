<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Estimates', 'Lists estimates (quotes), newest first.', ActionEffect::Read)]
class ZohoBooksListEstimatesNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::advanced($this->customerField()),
            'status' => Field::advanced(Field::select('Status', ['draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined', 'invoiced' => 'Invoiced', 'expired' => 'Expired'])),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $estimates = $this->listAll($run, $config, '/estimates', 'estimates', array_filter([
            'customer_id' => $this->optionalId($config, 'customer_id', 'The customer'),
            'status' => in_array($config['status'] ?? null, ['draft', 'sent', 'accepted', 'declined', 'invoiced', 'expired'], true) ? $config['status'] : null,
            'sort_column' => 'created_time',
            'sort_order' => 'D',
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 50));

        return ['estimates' => array_map($this->shapeEstimate(...), $estimates), 'count' => count($estimates)];
    }
}
