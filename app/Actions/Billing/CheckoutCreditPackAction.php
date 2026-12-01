<?php

namespace App\Actions\Billing;

use App\Enums\Billing\Feature;
use App\Enums\Billing\OneTimePurchase;
use App\Enums\Billing\PaymentGateway;
use App\Exceptions\FeatureNotAvailableException;
use App\Models\Billing\CreditPack;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\BillingUrls;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Data\OneTimeCheckout;
use App\Services\Billing\Gateways\GatewayManager;
use App\Services\Billing\PackCatalog;
use InvalidArgumentException;

/**
 * Starts the purchase of a one-off credit top-up. The pack is recorded
 * `Pending` and only credited once the gateway reports the payment.
 */
class CheckoutCreditPackAction
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly PackCatalog $catalog,
        private readonly BillingUrls $urls,
    ) {}

    /**
     * @return array{pack: CreditPack, checkout: CheckoutSession}
     */
    public function execute(Workspace $workspace, string $packKey, User $purchaser, ?PaymentGateway $gateway = null): array
    {
        $plan = $workspace->currentPlan();

        if (! $plan?->hasFeature(Feature::CreditPacks)) {
            throw new FeatureNotAvailableException(Feature::CreditPacks);
        }

        $packConfig = $this->catalog->find($packKey);

        if ($packConfig === null) {
            throw new InvalidArgumentException("Unknown credit pack key: {$packKey}");
        }

        $gateway = $this->gateways->resolveForPurchase($gateway);

        $creditPack = $workspace->creditPacks()->create([
            'purchased_by' => $purchaser->id,
            'pack_key' => $packKey,
            'credits_amount' => $packConfig['credits'],
            'price_cents' => $packConfig['price_cents'],
            'currency' => (string) config('payments.currency'),
            'gateway' => $gateway,
        ]);

        $checkout = $this->gateways->driver($gateway)->checkoutOneTime(new OneTimeCheckout(
            workspace: $workspace,
            purchase: OneTimePurchase::CreditPack,
            purchaseId: $creditPack->id,
            description: $packConfig['label'],
            amountCents: $packConfig['price_cents'],
            buyer: $purchaser,
            successUrl: $this->urls->packSuccess($workspace),
            cancelUrl: $this->urls->packCancel($workspace),
        ));

        $creditPack->update(['checkout_reference' => $checkout->reference]);

        return ['pack' => $creditPack, 'checkout' => $checkout];
    }
}
