<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('List Abandoned Checkouts', 'Lists checkouts customers started and did not finish, newest first, with their cart and email. As a trigger it starts the flow once for each abandoned checkout (Shopify has no webhook for it, so it checks every few minutes).', ActionEffect::Read)]
#[Trigger('Shopify: Abandoned checkout', 'Starts the flow once for each checkout a customer left without paying, with the cart and the email to reach them.')]
class ShopifyListAbandonedCheckoutsNode extends AbstractShopifyTriggerNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['open' => 'Still open', 'closed' => 'Completed'], null, 'open'),
            ...$this->windowFields(),
        ];
    }

    protected function path(): string
    {
        return '/checkouts.json';
    }

    protected function itemsKey(): string
    {
        return 'checkouts';
    }

    public function webhookTopic(): ?string
    {
        return null;
    }

    protected function filters(array $config): array
    {
        return [
            'status' => $config['status'] ?? 'open',
        ];
    }
}
