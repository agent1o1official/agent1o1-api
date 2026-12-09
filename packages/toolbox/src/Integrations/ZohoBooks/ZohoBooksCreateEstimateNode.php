<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Estimate', 'Creates a draft estimate (quote) for a customer from a list of lines.', ActionEffect::External)]
class ZohoBooksCreateEstimateNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required($this->customerField()),
            'line_items' => Field::required(Field::json('Lines (JSON)', 'A list, e.g. [{"name": "Consulting", "rate": 120, "quantity": 2}]. Use item_id to bill a saved item.')),
            'date' => Field::advanced(Field::datetime('Estimate date', 'Empty is today.')),
            'expiry_date' => Field::advanced(Field::datetime('Valid until')),
            'reference' => Field::advanced(Field::text('Reference')),
            'notes' => Field::advanced(Field::textarea('Notes shown on the estimate')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $estimate = $this->books($run, $config, 'POST', '/estimates', [], array_filter([
            'customer_id' => $this->numericId($config, 'customer_id', 'The customer'),
            'line_items' => $this->lineItems($config),
            'date' => $this->date($config, 'date'),
            'expiry_date' => $this->date($config, 'expiry_date'),
            'reference_number' => filled($config['reference'] ?? null) ? trim((string) $config['reference']) : null,
            'notes' => filled($config['notes'] ?? null) ? (string) $config['notes'] : null,
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeEstimate((array) ($estimate['estimate'] ?? []));
    }
}
