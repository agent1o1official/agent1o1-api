<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Mark Invoice Sent or Void', 'Marks a draft invoice as sent without emailing it, or voids an invoice.', ActionEffect::Write)]
class ZohoBooksMarkInvoiceNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'invoice_id' => Field::required(Field::text('Invoice id', 'An id from a previous step (a long number).')),
            'status' => Field::required(Field::select('Mark as', ['sent' => 'Sent', 'void' => 'Void'], null, 'sent')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'invoice_id', 'The invoice');
        $status = ($config['status'] ?? 'sent') === 'void' ? 'void' : 'sent';

        $this->books($run, $config, 'POST', "/invoices/{$id}/status/{$status}");

        return ['id' => $id, 'status' => $status];
    }
}
