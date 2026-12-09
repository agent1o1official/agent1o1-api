<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Promotion Codes', 'Lists the codes customers can type in to get a coupon.', ActionEffect::Read)]
class StripeListPromotionCodesNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'code' => Field::text('Code', 'Only this exact code.', 'SUMMER20'),
            'coupon_id' => Field::dynamic('Coupon', 'stripe.coupons', 'Only codes for this coupon.'),
            'active' => Field::select('Status', ['' => 'Any', 'true' => 'Active', 'false' => 'Inactive']),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/promotion_codes', 'promotion_codes', [
            'code' => filled($config['code'] ?? null) ? trim((string) $config['code']) : null,
            'coupon' => filled($config['coupon_id'] ?? null) ? trim((string) $config['coupon_id']) : null,
            'active' => filled($config['active'] ?? null) ? filter_var($config['active'], FILTER_VALIDATE_BOOLEAN) : null,
        ]);
    }

    /**
     * Promotion codes name their coupon `coupon` in this version; an account on a
     * newer one would need a different request, so the call says which it means.
     */
    protected function apiVersion(): ?string
    {
        return '2024-06-20';
    }
}
