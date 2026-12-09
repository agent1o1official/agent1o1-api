<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Delete Coupon', 'Deletes a coupon so it can\'t be used again. Customers who already have it keep it.', ActionEffect::Destructive)]
class StripeDeleteCouponNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'coupon_id' => Field::required(Field::dynamic('Coupon', 'stripe.coupons', null, 'SUMMER20')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $coupon = $this->requiredString($config, 'coupon_id', 'The coupon');

        if (preg_match('/^[A-Za-z0-9_-]{1,100}$/', $coupon) !== 1) {
            throw new InvalidArgumentException("\"{$coupon}\" is not a Stripe coupon id.");
        }

        $result = $this->stripe($run, $config, 'DELETE', "/coupons/{$coupon}");

        return ['deleted' => (bool) ($result['deleted'] ?? false), 'coupon_id' => $coupon];
    }
}
