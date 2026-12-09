<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Invoices', 'Lists invoices, newest first, optionally of one customer or status.', ActionEffect::Read)]
class ZohoBooksListInvoicesNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::advanced($this->customerField()),
            'status' => Field::advanced(Field::select('Status', ['draft' => 'Draft', 'sent' => 'Sent', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void', 'unpaid' => 'Unpaid', 'partially_paid' => 'Partially paid'])),
            'search' => Field::advanced(Field::text('Search', 'Number, reference or customer name.')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $invoices = $this->listAll($run, $config, '/invoices', 'invoices', array_filter([
            'customer_id' => $this->optionalId($config, 'customer_id', 'The customer'),
            'status' => in_array($config['status'] ?? null, ['draft', 'sent', 'overdue', 'paid', 'void', 'unpaid', 'partially_paid'], true) ? $config['status'] : null,
            'search_text' => filled($config['search'] ?? null) ? trim((string) $config['search']) : null,
            'sort_column' => 'created_time',
            'sort_order' => 'D',
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 50));

        return ['invoices' => array_map($this->shapeInvoice(...), $invoices), 'count' => count($invoices)];
    }
}
