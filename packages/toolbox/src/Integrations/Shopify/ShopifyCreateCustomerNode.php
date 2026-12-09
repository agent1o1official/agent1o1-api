<?php

namespace Agent1o1\Toolbox\Integrations\Shopify;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Customer', 'Creates a customer. Needs an email address or a phone number.', ActionEffect::Write)]
class ShopifyCreateCustomerNode extends AbstractShopifyNode
{
    protected function configFields(): array
    {
        return [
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
        if (blank($config['email'] ?? null) && blank($config['phone'] ?? null)) {
            throw new InvalidArgumentException('A customer needs an email address or a phone number.');
        }

        return (array) ($this->shopify($run, $config, 'POST', '/customers.json', ['customer' => [
            ...$this->filled($config, ['email', 'first_name', 'last_name', 'phone', 'note']),
            'tags' => $this->tags($config),
            'accepts_marketing' => filled($config['accepts_marketing'] ?? null) ? filter_var($config['accepts_marketing'], FILTER_VALIDATE_BOOLEAN) : null,
        ]])['customer'] ?? []);
    }
}
