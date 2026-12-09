<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Invoice', 'Reads an invoice with its lines. Says whether it exists.', ActionEffect::Read)]
class ZohoBooksGetInvoiceNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'invoice_id' => Field::required(Field::text('Invoice id', 'An id from a previous step (a long number).')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'invoice_id', 'The invoice');
        $response = $this->booksResponse($run, $config, 'GET', "/invoices/{$id}");

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $id];
        }

        $this->assertOk($response);
        $invoice = (array) $response->json('invoice');

        return [...$this->shapeInvoice($invoice), 'lines' => array_map(fn (array $line): array => ['item_id' => $line['item_id'] ?? null, 'name' => $line['name'] ?? null, 'description' => $line['description'] ?? null, 'rate' => $line['rate'] ?? null, 'quantity' => $line['quantity'] ?? null, 'total' => $line['item_total'] ?? null], array_values(array_filter((array) ($invoice['line_items'] ?? []), 'is_array'))), 'found' => true];
    }
}
