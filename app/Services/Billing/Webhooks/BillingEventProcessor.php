<?php

namespace App\Services\Billing\Webhooks;

use App\Actions\Billing\ActivateCreditPackAction;
use App\Actions\Billing\ActivatePlanGrantAction;
use App\Actions\Billing\OpenUsagePeriodForSubscriptionAction;
use App\Actions\Billing\RevokePlanGrantAction;
use App\Enums\Billing\BillingInterval;
use App\Enums\Billing\CreditPackStatus;
use App\Enums\Billing\OneTimePurchase;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\PlanGrantStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\Referrals\ReferralPaymentSource;
use App\Jobs\Referrals\ProcessReferralPaymentJob;
use App\Jobs\Referrals\ProcessReferralRefundJob;
use App\Models\Billing\BillingCustomer;
use App\Models\Billing\CreditGrant;
use App\Models\Billing\CreditPack;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\Billing\Subscription;
use App\Models\Workspaces\Workspace;
use App\Notifications\Billing\CreditPackPurchasedNotification;
use App\Notifications\Billing\PaymentFailedNotification;
use App\Notifications\Billing\PaymentRecoveredNotification;
use App\Notifications\Billing\PlanPurchasedNotification;
use App\Notifications\Billing\SubscriptionCanceledNotification;
use App\Notifications\Billing\SubscriptionRenewedNotification;
use App\Services\Analytics\ProductAnalytics;
use App\Services\Billing\CreditWallet;
use App\Services\Billing\Gateways\GatewayManager;
use App\Services\Billing\Policies\TrialCreditPolicy;
use App\Services\Billing\Webhooks\Events\BillingEvent;
use App\Services\Billing\Webhooks\Events\CustomerDeleted;
use App\Services\Billing\Webhooks\Events\OneTimePaymentSucceeded;
use App\Services\Billing\Webhooks\Events\PaymentDisputed;
use App\Services\Billing\Webhooks\Events\PaymentRefunded;
use App\Services\Billing\Webhooks\Events\SubscriptionChanged;
use App\Services\Billing\Webhooks\Events\SubscriptionEnded;
use App\Services\Billing\Webhooks\Events\SubscriptionPaymentFailed;
use App\Services\Billing\Webhooks\Events\SubscriptionPaymentSucceeded;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Referrals\ReferralPaymentData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * What the app does when a gateway reports a billing event. Every gateway's
 * webhook handler feeds this the same normalised events, so a renewal, a
 * failed charge or a refund is handled identically whether Stripe or
 * Razorpay holds the money.
 *
 * Exceptions from the core bookkeeping (subscription rows, credits, plan
 * grants) propagate, so the delivery fails and the gateway retries it. Side
 * effects that must never cause a retry storm (analytics, the referral
 * program, the trial card check) swallow and report their own failures.
 */
class BillingEventProcessor
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
        private readonly OpenUsagePeriodForSubscriptionAction $openUsagePeriod,
        private readonly GatewayManager $gateways,
    ) {}

    public function process(BillingEvent $event): void
    {
        match (true) {
            $event instanceof SubscriptionChanged => $this->subscriptionChanged($event),
            $event instanceof SubscriptionEnded => $this->subscriptionEnded($event),
            $event instanceof SubscriptionPaymentSucceeded => $this->paymentSucceeded($event),
            $event instanceof SubscriptionPaymentFailed => $this->paymentFailed($event),
            $event instanceof OneTimePaymentSucceeded => $this->oneTimePaymentSucceeded($event),
            $event instanceof PaymentRefunded => $this->paymentRefunded($event),
            $event instanceof PaymentDisputed => $this->paymentDisputed($event),
            $event instanceof CustomerDeleted => $this->customerDeleted($event),
            default => null,
        };
    }

    /**
     * Mirrors the subscription locally, keeps the workspace's usage period on
     * its plan and billing cycle, and announces it when it starts entitling
     * the workspace: reported as new by the gateway, or moving into an
     * entitling status (Razorpay's checkout row going live, or a Stripe
     * subscription whose first payment needed authentication).
     */
    private function subscriptionChanged(SubscriptionChanged $event): void
    {
        $workspace = $this->workspaceFor($event->gateway, $event->gatewayId(), $event->customerId(), $event->workspaceId);

        if ($workspace === null) {
            Log::warning('Billing webhook for an unknown subscription', ['gateway' => $event->gateway->value, 'subscription' => $event->gatewayId()]);

            return;
        }

        $this->rememberCustomer($workspace, $event->gateway, $event->customerId());

        [$subscription, $wasEntitling] = $this->upsertSubscription($workspace, $event->gateway, $event->attributes);

        $this->openUsagePeriod->execute($workspace, $subscription->plan, $subscription);

        // The purchase notice is keyed by the subscription id, so announcing
        // a start the gateway reports twice still sends it once.
        if (! $subscription->valid() || ($wasEntitling && ! $event->isNew)) {
            return;
        }

        if ($subscription->status === SubscriptionStatus::Trialing) {
            $this->checkTrialCard($workspace, $subscription, $event);
        }

        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($workspace),
            new PlanPurchasedNotification($workspace, $subscription->plan?->name, $subscription->gateway_id),
        );

        $this->capture($workspace, 'subscription_started', $subscription);
    }

    /**
     * The end of the line. A gateway ends a subscription both when a customer
     * cancels and when it gives up after exhausting its retries: an open
     * dunning cycle is what separates the two, so it is read first.
     */
    private function subscriptionEnded(SubscriptionEnded $event): void
    {
        $workspace = $this->workspaceFor($event->gateway, $event->gatewayId(), $event->customerId(), $event->workspaceId);

        if ($workspace === null) {
            return;
        }

        $existing = $workspace->subscriptions()->forGateway($event->gateway, $event->gatewayId())->first();
        $afterFailedPayments = $existing?->inDunning() ?? false;
        $alreadyEnded = $existing !== null && $existing->status === SubscriptionStatus::Canceled;

        [$subscription] = $this->upsertSubscription($workspace, $event->gateway, $event->attributes);

        $subscription->clearDunning();

        if ($alreadyEnded) {
            return;
        }

        $this->capture($workspace, 'subscription_canceled', $subscription);

        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($workspace),
            new SubscriptionCanceledNotification($workspace, $afterFailedPayments),
        );
    }

    /**
     * Collection succeeded. Closes any open dunning cycle and says so, but
     * only if there was one, so an ordinary renewal doesn't produce a
     * "payment recovered" notice nobody was waiting for. An ordinary renewal
     * gets its own quieter notice instead; the first charge at checkout stays
     * silent, since `PlanPurchasedNotification` already covers it.
     */
    private function paymentSucceeded(SubscriptionPaymentSucceeded $event): void
    {
        $workspace = $this->workspaceFor($event->gateway, $event->subscriptionId, $event->customerId, $event->workspaceId);

        if ($workspace === null) {
            return;
        }

        $subscription = $this->subscriptionFor($workspace, $event->gateway, $event->subscriptionId);
        $recovered = $subscription?->clearDunning() ?? false;

        if ($recovered) {
            $this->notifications->dispatch(
                $this->notifications->ownersAndAdmins($workspace),
                new PaymentRecoveredNotification($workspace),
            );
        } elseif ($event->isRenewal) {
            $this->notifications->dispatch(
                $this->notifications->ownersAndAdmins($workspace),
                new SubscriptionRenewedNotification($workspace, $event->reference),
            );
        }

        $this->safely(function () use ($workspace, $event): void {
            if ($event->amountCents <= 0) {
                return;
            }

            // Attributed to the plan the charge was for, read off its price;
            // a charge that names no price is not attributed to any plan.
            $plan = $event->priceReference !== null
                ? Plan::findByGatewayPrice($event->gateway, $event->priceReference)
                : null;
            $interval = $plan?->intervalForGatewayPrice($event->gateway, (string) $event->priceReference);

            ProcessReferralPaymentJob::dispatch(new ReferralPaymentData(
                workspaceId: $workspace->id,
                reference: $event->reference,
                paymentIntentId: $event->paymentReference,
                source: ReferralPaymentSource::Subscription,
                amountCents: $event->amountCents,
                currency: $event->currency,
                planId: $plan?->id,
                interval: $interval,
            ));
        });
    }

    /**
     * Records the dunning cycle and tells the workspace what happened.
     *
     * No grace period is granted here or anywhere else: `past_due` stops
     * entitling the moment the gateway reports it, because every workflow
     * run and agent turn costs real model spend. The state recorded below
     * exists to *explain* that in-product, not to soften it.
     */
    private function paymentFailed(SubscriptionPaymentFailed $event): void
    {
        $workspace = $this->workspaceFor($event->gateway, $event->subscriptionId, $event->customerId, $event->workspaceId);

        if ($workspace === null) {
            return;
        }

        // Null for a failed one-off charge, which has no dunning cycle to
        // record but still warrants telling someone.
        $subscription = $this->subscriptionFor($workspace, $event->gateway, $event->subscriptionId);
        $attempts = max($event->attempts ?? (($subscription?->dunning_attempts ?? 0) + 1), 1);

        $subscription?->markDunning($event->invoiceId, $attempts);

        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($workspace),
            new PaymentFailedNotification($workspace, $attempts, $event->invoiceId, $event->nextAttemptAt),
        );
    }

    /**
     * Fulfils a paid credit pack or lifetime plan. Both activations are
     * idempotent, so a redelivered event is harmless.
     */
    private function oneTimePaymentSucceeded(OneTimePaymentSucceeded $event): void
    {
        $purchase = match ($event->purchase) {
            OneTimePurchase::CreditPack => CreditPack::query()->find($event->purchaseId),
            OneTimePurchase::PlanGrant => PlanGrant::query()->find($event->purchaseId),
        };

        if ($purchase === null) {
            Log::warning('Billing webhook for an unknown purchase', ['gateway' => $event->gateway->value, 'purchase' => $event->purchase->value, 'id' => $event->purchaseId]);

            return;
        }

        $workspace = $purchase->workspace;

        if ($workspace !== null) {
            $this->rememberCustomer($workspace, $event->gateway, $event->customerId);
        }

        $alreadyFulfilled = $purchase instanceof CreditPack
            ? $purchase->status === CreditPackStatus::Active
            : $purchase->status === PlanGrantStatus::Active;

        $purchase->forceFill(array_filter([
            'gateway' => $event->gateway,
            'payment_reference' => $event->paymentReference,
            'checkout_reference' => $purchase->checkout_reference ?? $event->checkoutReference,
        ]))->save();

        if ($purchase instanceof CreditPack) {
            app(ActivateCreditPackAction::class)->execute($purchase);
        } else {
            app(ActivatePlanGrantAction::class)->execute($purchase);
        }

        if ($alreadyFulfilled || $workspace === null) {
            return;
        }

        $this->notifications->dispatch(
            $this->notifications->ownersAndAdmins($workspace),
            $purchase instanceof CreditPack
                ? new CreditPackPurchasedNotification($workspace, $purchase)
                : new PlanPurchasedNotification($workspace, $purchase->plan?->name, $purchase->id),
        );

        $this->safely(function () use ($purchase, $event): void {
            if ($event->paymentReference === null || $event->amountCents <= 0) {
                return;
            }

            ProcessReferralPaymentJob::dispatch(new ReferralPaymentData(
                workspaceId: $purchase->workspace_id,
                reference: $event->paymentReference,
                paymentIntentId: $event->paymentReference,
                source: $purchase instanceof PlanGrant ? ReferralPaymentSource::Lifetime : ReferralPaymentSource::CreditPack,
                amountCents: $event->amountCents,
                currency: $event->currency,
                planId: $purchase instanceof PlanGrant ? $purchase->plan_id : null,
                interval: $purchase instanceof PlanGrant ? BillingInterval::Lifetime : null,
            ));
        });
    }

    /**
     * A refunded purchase stops entitling the workspace: a lifetime grant has
     * no expiry or status to lapse, so nothing else would ever withdraw it.
     */
    private function paymentRefunded(PaymentRefunded $event): void
    {
        $this->revokePlanGrant($event->paymentReference);
        $this->revokeCredits($event->paymentReference, 'Payment refunded');
        $this->withdrawReferralRewards($event->paymentReference, $event->fullyRefunded, 'Payment refunded');
    }

    private function paymentDisputed(PaymentDisputed $event): void
    {
        $this->revokePlanGrant($event->paymentReference);
        $this->revokeCredits($event->paymentReference, 'Payment disputed');
        $this->withdrawReferralRewards($event->paymentReference, true, 'Payment disputed');
    }

    /**
     * The gateway deleted the customer and, with it, every subscription it
     * held. The workspace keeps its history; it just stops being billed there.
     */
    private function customerDeleted(CustomerDeleted $event): void
    {
        $customer = BillingCustomer::query()
            ->where('gateway', $event->gateway)
            ->where('gateway_customer_id', $event->customerId)
            ->first();

        if ($customer === null) {
            return;
        }

        Subscription::query()
            ->where('workspace_id', $customer->workspace_id)
            ->where('gateway', $event->gateway)
            ->whereIn('status', SubscriptionStatus::liveValues())
            ->update(['status' => SubscriptionStatus::Canceled, 'ends_at' => now()]);

        $customer->delete();
    }

    /**
     * Creates or updates the local row for a gateway subscription, returning
     * it with whether it entitled the workspace before this change.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{0: Subscription, 1: bool}
     */
    private function upsertSubscription(Workspace $workspace, PaymentGateway $gateway, array $attributes): array
    {
        return DB::transaction(function () use ($workspace, $gateway, $attributes): array {
            $subscription = Subscription::query()
                ->forGateway($gateway, (string) $attributes['gateway_id'])
                ->lockForUpdate()
                ->first();

            $wasEntitling = $subscription?->valid() ?? false;

            $subscription ??= new Subscription([
                'workspace_id' => $workspace->id,
                'type' => Subscription::DEFAULT_TYPE,
            ]);

            // Keep what the gateway didn't say: an unrecognised price leaves
            // the plan we already knew, and a trimmed event (a deletion
            // carries no items) leaves the price. Only the scheduled end may
            // legitimately turn null, when a cancellation is undone; except
            // that Razorpay never reports a cancellation scheduled for the
            // cycle end, which we recorded ourselves when it was asked for.
            $endsAt = $attributes['ends_at'] ?? null;
            $attributes = array_filter($attributes, fn (mixed $value): bool => $value !== null);
            $attributes['ends_at'] = $endsAt;

            if ($endsAt === null && $subscription->onGracePeriod() && $gateway === PaymentGateway::Razorpay) {
                $attributes['ends_at'] = $subscription->ends_at;
            }

            $subscription->forceFill($attributes)->save();

            $workspace->unsetRelation('subscriptions');

            return [$subscription->refresh(), $wasEntitling];
        });
    }

    /**
     * One trial per card: when a trial starts, its card is compared with
     * every earlier trial, and prepaid cards are refused. A refused card ends
     * the trial at once, so the first period is charged now. Never fails the
     * webhook.
     */
    private function checkTrialCard(Workspace $workspace, Subscription $subscription, SubscriptionChanged $event): void
    {
        $this->safely(function () use ($workspace, $subscription, $event): void {
            $reason = app(TrialCreditPolicy::class)->checkCard($workspace, $subscription, $event->card?->fingerprint, $event->card?->funding);

            if ($reason === null) {
                return;
            }

            $driver = $this->gateways->forSubscription($subscription);

            if ($event->gateway === PaymentGateway::Stripe) {
                $driver->endTrial($subscription);
            } else {
                // Razorpay can't bring a charge forward: the trial is
                // cancelled instead, and the customer subscribes again paid.
                $driver->cancel($subscription);
            }

            Log::info('Trial ended at start', ['workspace_id' => $workspace->id, 'gateway' => $event->gateway->value, 'reason' => $reason]);
        });
    }

    /**
     * The workspace an event belongs to: through the subscription row we
     * already hold, the gateway customer, or the workspace id our checkout
     * stamped on the payment, in that order of trust.
     */
    private function workspaceFor(PaymentGateway $gateway, ?string $subscriptionId, ?string $customerId, ?string $workspaceId): ?Workspace
    {
        if ($subscriptionId !== null) {
            $workspace = Subscription::query()->forGateway($gateway, $subscriptionId)->first()?->workspace;

            if ($workspace !== null) {
                return $workspace;
            }
        }

        if ($customerId !== null) {
            $workspace = BillingCustomer::findWorkspace($gateway, $customerId);

            if ($workspace !== null) {
                return $workspace;
            }
        }

        return $workspaceId !== null ? Workspace::query()->find($workspaceId) : null;
    }

    private function subscriptionFor(Workspace $workspace, PaymentGateway $gateway, ?string $subscriptionId): ?Subscription
    {
        if ($subscriptionId !== null) {
            return $workspace->subscriptions()->forGateway($gateway, $subscriptionId)->first();
        }

        $subscription = $workspace->subscription();

        return $subscription?->gateway === $gateway ? $subscription : null;
    }

    private function rememberCustomer(Workspace $workspace, PaymentGateway $gateway, ?string $customerId): void
    {
        if ($customerId === null || $customerId === '') {
            return;
        }

        BillingCustomer::query()->firstOrCreate(
            ['workspace_id' => $workspace->id, 'gateway' => $gateway],
            ['gateway_customer_id' => $customerId],
        );
    }

    /**
     * Takes back the credits a refunded or disputed payment bought: the
     * unspent part of the wallet grant it paid for is revoked, and whatever
     * was already spent becomes debt that the workspace's next grant pays
     * first. A customer cannot buy credits, spend them and get the money back.
     */
    private function revokeCredits(string $paymentReference, string $reason): void
    {
        CreditGrant::query()
            ->where('payment_reference', $paymentReference)
            ->whereNull('revoked_at')
            ->get()
            ->each(fn (CreditGrant $grant): int => app(CreditWallet::class)->revoke($grant, $reason, spentBecomesDebt: true));
    }

    private function revokePlanGrant(string $paymentReference): void
    {
        $grant = PlanGrant::query()->where('payment_reference', $paymentReference)->first();

        if ($grant !== null) {
            app(RevokePlanGrantAction::class)->execute($grant);
        }
    }

    private function withdrawReferralRewards(string $paymentReference, bool $fullyRefunded, string $reason): void
    {
        $this->safely(fn () => ProcessReferralRefundJob::dispatch($paymentReference, $fullyRefunded, $reason));
    }

    /**
     * Billing funnel events for product analytics, attributed to the
     * workspace owner, who is the person that subscribed.
     */
    private function capture(Workspace $workspace, string $event, Subscription $subscription): void
    {
        $this->safely(fn () => app(ProductAnalytics::class)->capture(
            (string) $workspace->owner_id,
            $event,
            [
                'gateway' => $subscription->gateway->value,
                'status' => $subscription->status->value,
                'is_trial' => $subscription->status === SubscriptionStatus::Trialing,
            ],
            (string) $workspace->getKey(),
        ));
    }

    /**
     * Side effects that ride along on billing webhooks; a bug in one must
     * never turn a delivery into a 5xx and a retry storm.
     */
    private function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
