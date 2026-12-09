<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Bill', 'Records a bill from a vendor, from a list of lines that name an account.', ActionEffect::External)]
class ZohoBooksCreateBillNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'vendor_id' => Field::required($this->vendorField()),
            'bill_number' => Field::required(Field::text('Bill number', 'The vendor invoice number.')),
            'line_items' => Field::required(Field::json('Lines (JSON)', 'A list, e.g. [{"account_id": "460000000012345", "description": "Paper", "rate": 40, "quantity": 5}].')),
            'date' => Field::advanced(Field::datetime('Bill date', 'Empty is today.')),
            'due_date' => Field::advanced(Field::datetime('Due date')),
            'notes' => Field::advanced(Field::textarea('Notes')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $bill = $this->books($run, $config, 'POST', '/bills', [], array_filter([
            'vendor_id' => $this->numericId($config, 'vendor_id', 'The vendor'),
            'bill_number' => $this->requiredString($config, 'bill_number', 'The bill number'),
            'line_items' => $this->lineItems($config),
            'date' => $this->date($config, 'date'),
            'due_date' => $this->date($config, 'due_date'),
            'notes' => filled($config['notes'] ?? null) ? (string) $config['notes'] : null,
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeBill((array) ($bill['bill'] ?? []));
    }
}
