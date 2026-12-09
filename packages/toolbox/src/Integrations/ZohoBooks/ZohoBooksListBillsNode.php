<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Bills', 'Lists bills from vendors, newest first.', ActionEffect::Read)]
class ZohoBooksListBillsNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'vendor_id' => Field::advanced($this->vendorField()),
            'status' => Field::advanced(Field::select('Status', ['draft' => 'Draft', 'open' => 'Open', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void', 'unpaid' => 'Unpaid', 'partially_paid' => 'Partially paid'])),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $bills = $this->listAll($run, $config, '/bills', 'bills', array_filter([
            'vendor_id' => $this->optionalId($config, 'vendor_id', 'The vendor'),
            'status' => in_array($config['status'] ?? null, ['draft', 'open', 'overdue', 'paid', 'void', 'unpaid', 'partially_paid'], true) ? $config['status'] : null,
            'sort_column' => 'created_time',
            'sort_order' => 'D',
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 50));

        return ['bills' => array_map($this->shapeBill(...), $bills), 'count' => count($bills)];
    }
}
