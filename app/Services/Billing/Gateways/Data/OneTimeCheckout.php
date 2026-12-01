<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\OneTimePurchase;
use App\Models\User;
use App\Models\Workspaces\Workspace;

/**
 * A single payment for something that is not a subscription: a lifetime
 * plan or a credit pack. `$purchaseId` is the local row (plan grant or
 * credit pack) the payment fulfils; it travels in the gateway's metadata so
 * the webhook can find it again.
 */
final readonly class OneTimeCheckout
{
    public function __construct(
        public Workspace $workspace,
        public OneTimePurchase $purchase,
        public string $purchaseId,
        public string $description,
        public int $amountCents,
        public ?User $buyer,
        public string $successUrl,
        public string $cancelUrl,
        public bool $allowPromotionCodes = false,
        /** The gateway's own catalogue price, when it has one (a Stripe lifetime price). */
        public ?string $gatewayPriceId = null,
    ) {}

    /**
     * @return array{type: string, purchase_id: string, workspace_id: string, credit_pack_id?: string, plan_grant_id?: string}
     */
    public function metadata(): array
    {
        return [
            'type' => $this->purchase->value,
            'purchase_id' => $this->purchaseId,
            'workspace_id' => (string) $this->workspace->getKey(),
            $this->purchase->idKey() => $this->purchaseId,
        ];
    }
}
