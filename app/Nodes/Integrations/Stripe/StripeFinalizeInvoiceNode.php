<?php

namespace App\Nodes\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Finalize Invoice', 'Locks a draft invoice so it can be paid. An invoice set to charge automatically is charged soon after.', ActionEffect::External)]
class StripeFinalizeInvoiceNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'invoice_id' => Field::required(Field::text('Invoice ID', null, 'in_...')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->stripe($run, $config, 'POST', '/invoices/'.$this->stripeId($config, 'invoice_id', 'in', 'invoice id').'/finalize');
    }
}
