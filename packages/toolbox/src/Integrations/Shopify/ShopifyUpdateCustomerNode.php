<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Customer', 'Changes the fields you fill in on a customer and leaves the rest as they are.', ActionEffect::Write)]
class ShopifyUpdateCustomerNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::required(Field::dynamic('Customer', 'shopify.customers', null, '207119551')),
            'email' => Field::text('Email', null, 'ada@example.com'),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
            'phone' => Field::advanced(Field::text('Phone', 'With the country code, like +14155550123.')),
            'tags' => Field::advanced(Field::list('Tags')),
            'note' => Field::advanced(Field::text('Note')),
            'accepts_marketing' => Field::advanced(Field::select('Email marketing', ['' => 'Leave as it is', 'true' => 'Subscribed', 'false' => 'Not subscribed'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->shopifyId($config, 'customer_id', 'customer id');

        return (array) ($this->shopify($run, $config, 'PUT', "/customers/{$id}.json", ['customer' => [
            'id' => (int) $id,
            ...$this->filled($config, ['email', 'first_name', 'last_name', 'phone', 'note']),
            'tags' => $this->tags($config),
            'accepts_marketing' => filled($config['accepts_marketing'] ?? null) ? filter_var($config['accepts_marketing'], FILTER_VALIDATE_BOOLEAN) : null,
        ]])['customer'] ?? []);
    }
}
