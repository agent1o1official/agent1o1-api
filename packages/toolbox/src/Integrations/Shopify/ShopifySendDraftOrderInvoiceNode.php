<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Draft Order Invoice', 'Emails the customer a link to pay a draft order.', ActionEffect::External)]
class ShopifySendDraftOrderInvoiceNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'draft_order_id' => Field::required(Field::text('Draft order ID', null, '994118539')),
            'to' => Field::text('To', 'Leave empty to use the draft\'s email.'),
            'subject' => Field::text('Subject'),
            'custom_message' => Field::textarea('Message'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'draft_order_id', 'draft order id');
        $invoice = $this->shopify($run, $config, 'POST', "/draft_orders/{$id}/send_invoice.json", ['draft_order_invoice' => $this->filled($config, ['to', 'subject', 'custom_message'])]);

        return (array) ($invoice['draft_order_invoice'] ?? []);
    }
}
