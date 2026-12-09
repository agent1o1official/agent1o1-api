<?php

namespace App\Nodes\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Invoice', 'Deletes an invoice that has no payments. Voiding keeps the record.', ActionEffect::Destructive)]
class ZohoBooksDeleteInvoiceNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'invoice_id' => Field::required(Field::text('Invoice id', 'An id from a previous step (a long number).')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'invoice_id', 'The invoice');
        $response = $this->booksResponse($run, $config, 'DELETE', "/invoices/{$id}");

        if ($response->status() === 404) {
            return ['deleted' => false, 'id' => $id];
        }

        $this->assertOk($response);

        return ['deleted' => true, 'id' => $id];
    }
}
