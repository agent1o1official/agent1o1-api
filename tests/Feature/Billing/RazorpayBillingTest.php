<?php

use App\Actions\Billing\BillOverageCreditsAction;
use App\Enums\Billing\CreditPackStatus;
use App\Enums\Billing\OverageInvoiceAttemptStatus;
use App\Enums\Billing\PaymentGateway;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\CreditPack;
use App\Models\Billing\OverageInvoiceAttempt;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\Billing\ProcessedWebhookEvent;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Notifications\Billing\PaymentFailedNotification;
use App\Notifications\Billing\PlanPurchasedNotification;
use App\Notifications\Billing\SubscriptionCanceledNotification;
use App\Notifications\Billing\SubscriptionRenewedNotification;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;

/**
 * Razorpay end to end: checkout creates the subscription or order and hands
 * the frontend the modal's options, the browser's confirmation is verified
 * and settled straight away, and the webhooks keep everything in step after.
 * Razorpay's API is faked with `Http::fake()`; nothing reaches the network.
 */
beforeEach(function () {
    configureGateways(['stripe' => true, 'razorpay' => true], default: 'razorpay');
    Plan::factory()->create(['slug' => 'free', 'credits_monthly' => 100, 'stripe_price_id_monthly' => null]);
    config(['billing.default_plan' => 'free']);
});

function razorpayWorkspace(): Workspace
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);

    Passport::actingAs($owner);

    return $workspace;
}

function razorpayPlan(array $attributes = []): Plan
{
    return Plan::factory()->create([
        'name' => 'Pro',
        'credits_monthly' => 25000,
        'razorpay_plan_id_monthly' => 'plan_pro_monthly',
        'razorpay_plan_id_yearly' => 'plan_pro_yearly',
        'features' => ['credit_packs' => true],
        ...$attributes,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function razorpaySubscriptionEntity(string $id, Workspace $workspace, Plan $plan, string $status, array $overrides = []): array
{
    return [
        'id' => $id,
        'entity' => 'subscription',
        'plan_id' => 'plan_pro_monthly',
        'customer_id' => 'cust_rzp_acme',
        'status' => $status,
        'current_start' => now()->getTimestamp(),
        'current_end' => now()->addMonth()->getTimestamp(),
        'paid_count' => 1,
        'notes' => ['workspace_id' => $workspace->id, 'plan_id' => $plan->id, 'interval' => 'monthly'],
        ...$overrides,
    ];
}

/**
 * Posts a Razorpay webhook signed with the test webhook secret.
 *
 * @param  array<string, mixed>  $payload
 */
function postRazorpayWebhook(string $eventId, array $payload): TestResponse
{
    $body = json_encode($payload);

    return test()->call('POST', '/api/razorpay/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'rzp_webhook_secret'),
        'HTTP_X_RAZORPAY_EVENT_ID' => $eventId,
    ], $body);
}

function razorpayIncompleteSubscription(Workspace $workspace, Plan $plan, string $id = 'sub_rzp_1'): Subscription
{
    return Subscription::query()->create([
        'workspace_id' => $workspace->id,
        'plan_id' => $plan->id,
        'type' => 'default',
        'gateway' => PaymentGateway::Razorpay,
        'gateway_id' => $id,
        'status' => SubscriptionStatus::Incomplete,
        'gateway_price' => 'plan_pro_monthly',
        'interval' => 'monthly',
    ]);
}

/*
|--------------------------------------------------------------------------
| Checkout
|--------------------------------------------------------------------------
*/

it('creates a razorpay subscription and returns the checkout modal options', function () {
    Http::fake(['api.razorpay.com/v1/subscriptions' => Http::response([
        'id' => 'sub_rzp_new', 'entity' => 'subscription', 'plan_id' => 'plan_pro_monthly', 'status' => 'created', 'notes' => [],
    ])]);
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertOk()
        ->assertJsonPath('data.checkout.gateway', 'razorpay')
        ->assertJsonPath('data.checkout.flow', 'modal')
        ->assertJsonPath('data.checkout.reference', 'sub_rzp_new')
        ->assertJsonPath('data.checkout.options.key', 'rzp_test_key')
        ->assertJsonPath('data.checkout.options.subscription_id', 'sub_rzp_new')
        ->assertJsonPath('data.checkout.options.prefill.email', $workspace->owner->email);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.razorpay.com/v1/subscriptions'
        && $request['plan_id'] === 'plan_pro_monthly'
        && $request['notes']['workspace_id'] === $workspace->id
        && $request['notes']['plan_id'] === $plan->id
        && ! isset($request['start_at']));

    $local = $workspace->subscriptions()->sole();

    expect($local->gateway)->toBe(PaymentGateway::Razorpay)
        ->and($local->status)->toBe(SubscriptionStatus::Incomplete)
        ->and($local->valid())->toBeFalse();
});

it('delays the first razorpay charge by the trial', function () {
    Http::fake(['api.razorpay.com/v1/subscriptions' => Http::response(['id' => 'sub_rzp_trial', 'status' => 'created', 'plan_id' => 'plan_pro_monthly'])]);
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan(['trial_days' => 14]);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertOk();

    Http::assertSent(fn (Request $request): bool => isset($request['start_at'])
        && abs($request['start_at'] - now()->addDays(14)->getTimestamp()) < 5);
});

it('reuses an abandoned checkout for the same plan instead of creating another', function () {
    Http::fake();
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    razorpayIncompleteSubscription($workspace, $plan, 'sub_rzp_abandoned');

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertOk()->assertJsonPath('data.checkout.options.subscription_id', 'sub_rzp_abandoned');

    Http::assertNothingSent();
});

it('cancels an abandoned checkout for a different plan before starting a new one', function () {
    Http::fake([
        'api.razorpay.com/v1/subscriptions/sub_rzp_old/cancel' => Http::response(['id' => 'sub_rzp_old', 'status' => 'cancelled']),
        'api.razorpay.com/v1/subscriptions' => Http::response(['id' => 'sub_rzp_yearly', 'status' => 'created', 'plan_id' => 'plan_pro_yearly']),
    ]);
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    $old = razorpayIncompleteSubscription($workspace, $plan, 'sub_rzp_old');

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'yearly',
    ])->assertOk()->assertJsonPath('data.checkout.options.subscription_id', 'sub_rzp_yearly');

    expect($old->fresh()->status)->toBe(SubscriptionStatus::IncompleteExpired);
});

it('creates a razorpay order for a credit pack', function () {
    Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_rzp_pack', 'amount' => 900, 'currency' => 'USD'])]);
    $workspace = razorpayWorkspace();
    PlanGrant::factory()->forWorkspace($workspace)->forPlan(razorpayPlan())->active()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/credit-packs/checkout", ['pack_key' => 'small'])
        ->assertCreated()
        ->assertJsonPath('data.checkout.flow', 'modal')
        ->assertJsonPath('data.checkout.options.order_id', 'order_rzp_pack')
        ->assertJsonPath('data.checkout.options.amount', 900)
        ->assertJsonPath('data.checkout.options.currency', 'USD');

    $pack = CreditPack::query()->sole();

    expect($pack->gateway)->toBe(PaymentGateway::Razorpay)
        ->and($pack->checkout_reference)->toBe('order_rzp_pack')
        ->and($pack->status)->toBe(CreditPackStatus::Pending);

    Http::assertSent(fn (Request $request): bool => $request['amount'] === 900
        && $request['notes']['type'] === 'credit_pack'
        && $request['notes']['purchase_id'] === $pack->id);
});

it('sells a lifetime plan through a razorpay order for its lifetime price', function () {
    config(['billing.intervals.lifetime' => true]);
    Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_rzp_life', 'amount' => 49000, 'currency' => 'USD'])]);
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan(['price_lifetime' => 49000, 'stripe_price_id_lifetime' => null]);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'lifetime',
    ])->assertOk()->assertJsonPath('data.checkout.options.order_id', 'order_rzp_life');

    expect(PlanGrant::query()->sole()->checkout_reference)->toBe('order_rzp_life');
});

/*
|--------------------------------------------------------------------------
| Confirming from the browser
|--------------------------------------------------------------------------
*/

it('activates the subscription as soon as the browser confirms a signed payment', function () {
    Notification::fake();
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    razorpayIncompleteSubscription($workspace, $plan);

    Http::fake(['api.razorpay.com/v1/subscriptions/sub_rzp_1' => Http::response(razorpaySubscriptionEntity('sub_rzp_1', $workspace, $plan, 'active'))]);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/razorpay/confirm", [
        'razorpay_payment_id' => 'pay_rzp_1',
        'razorpay_subscription_id' => 'sub_rzp_1',
        'razorpay_signature' => hash_hmac('sha256', 'pay_rzp_1|sub_rzp_1', 'rzp_test_secret'),
    ])->assertOk()
        ->assertJsonPath('data.subscription.status', 'active')
        ->assertJsonPath('data.subscription.gateway', 'razorpay');

    $workspace->unsetRelation('subscriptions');

    expect($workspace->currentPlan()->id)->toBe($plan->id)
        ->and($workspace->billingCustomerId(PaymentGateway::Razorpay))->toBe('cust_rzp_acme');

    Notification::assertSentTo($workspace->owner, PlanPurchasedNotification::class);
});

it('refuses a confirmation whose signature does not match', function () {
    Http::fake();
    $workspace = razorpayWorkspace();
    razorpayIncompleteSubscription($workspace, razorpayPlan());

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/razorpay/confirm", [
        'razorpay_payment_id' => 'pay_rzp_1',
        'razorpay_subscription_id' => 'sub_rzp_1',
        'razorpay_signature' => hash_hmac('sha256', 'pay_rzp_1|sub_rzp_1', 'someone_elses_secret'),
    ])->assertStatus(422);

    Http::assertNothingSent();
    expect($workspace->subscriptions()->sole()->status)->toBe(SubscriptionStatus::Incomplete);
});

it('credits a pack as soon as the browser confirms its paid order', function () {
    $workspace = razorpayWorkspace();
    $pack = CreditPack::factory()->forWorkspace($workspace)->create(['credits_amount' => 1000, 'checkout_reference' => 'order_rzp_pack', 'gateway' => 'razorpay']);

    Http::fake(['api.razorpay.com/v1/orders/order_rzp_pack' => Http::response(['id' => 'order_rzp_pack', 'status' => 'paid', 'amount_paid' => 900, 'currency' => 'USD'])]);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/razorpay/confirm", [
        'razorpay_payment_id' => 'pay_rzp_pack',
        'razorpay_order_id' => 'order_rzp_pack',
        'razorpay_signature' => hash_hmac('sha256', 'order_rzp_pack|pay_rzp_pack', 'rzp_test_secret'),
    ])->assertOk()->assertJsonPath('data.credit_pack.status', 'active');

    expect($pack->fresh()->payment_reference)->toBe('pay_rzp_pack')
        ->and($workspace->fresh()->topup_credits)->toBe(1000);
});

it('cannot confirm an order that belongs to another workspace', function () {
    Http::fake();
    $other = app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Other']);
    CreditPack::factory()->forWorkspace($other)->create(['checkout_reference' => 'order_rzp_theirs']);
    $workspace = razorpayWorkspace();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/razorpay/confirm", [
        'razorpay_payment_id' => 'pay_rzp_x',
        'razorpay_order_id' => 'order_rzp_theirs',
        'razorpay_signature' => hash_hmac('sha256', 'order_rzp_theirs|pay_rzp_x', 'rzp_test_secret'),
    ])->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| Webhooks
|--------------------------------------------------------------------------
*/

it('activates a subscription from subscription.activated and announces it once', function () {
    Notification::fake();
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    razorpayIncompleteSubscription($workspace, $plan);

    $payload = ['entity' => 'event', 'event' => 'subscription.activated', 'payload' => [
        'subscription' => ['entity' => razorpaySubscriptionEntity('sub_rzp_1', $workspace, $plan, 'active')],
    ]];

    postRazorpayWebhook('evt_rzp_activated', $payload)->assertOk();
    postRazorpayWebhook('evt_rzp_activated', $payload)->assertOk();

    $subscription = $workspace->subscriptions()->sole();

    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->current_period_ends_at)->not->toBeNull()
        ->and($workspace->currentUsagePeriod()->fresh()->credits_limit)->toBe(25000)
        ->and(ProcessedWebhookEvent::query()->where('gateway', 'razorpay')->count())->toBe(1);

    Notification::assertSentToTimes($workspace->owner, PlanPurchasedNotification::class, 1);
});

it('treats an authenticated subscription with a future first charge as a trial', function () {
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    razorpayIncompleteSubscription($workspace, $plan);

    postRazorpayWebhook('evt_rzp_auth', ['event' => 'subscription.authenticated', 'payload' => [
        'subscription' => ['entity' => razorpaySubscriptionEntity('sub_rzp_1', $workspace, $plan, 'authenticated', [
            'start_at' => now()->addDays(14)->getTimestamp(),
            'current_start' => null,
            'current_end' => null,
        ])],
    ]])->assertOk();

    $subscription = $workspace->subscriptions()->sole();

    expect($subscription->status)->toBe(SubscriptionStatus::Trialing)
        ->and($subscription->onTrial())->toBeTrue()
        ->and($subscription->valid())->toBeTrue();
});

it('notifies on a renewal charge but stays quiet on the first one', function () {
    Notification::fake();
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    razorpayIncompleteSubscription($workspace, $plan)->forceFill(['status' => SubscriptionStatus::Active])->save();

    $charged = fn (int $paidCount, string $paymentId): array => ['event' => 'subscription.charged', 'payload' => [
        'subscription' => ['entity' => razorpaySubscriptionEntity('sub_rzp_1', $workspace, $plan, 'active', ['paid_count' => $paidCount])],
        'payment' => ['entity' => ['id' => $paymentId, 'amount' => 2900, 'currency' => 'USD', 'invoice_id' => "inv_{$paymentId}"]],
    ]];

    postRazorpayWebhook('evt_rzp_first', $charged(1, 'pay_first'))->assertOk();
    Notification::assertNotSentTo($workspace->owner, SubscriptionRenewedNotification::class);

    postRazorpayWebhook('evt_rzp_renewal', $charged(2, 'pay_renewal'))->assertOk();
    Notification::assertSentTo($workspace->owner, SubscriptionRenewedNotification::class);
});

it('opens a dunning cycle and withdraws the plan when a renewal fails', function () {
    Notification::fake();
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    razorpayIncompleteSubscription($workspace, $plan)->forceFill(['status' => SubscriptionStatus::Active])->save();

    postRazorpayWebhook('evt_rzp_pending', ['event' => 'subscription.pending', 'payload' => [
        'subscription' => ['entity' => razorpaySubscriptionEntity('sub_rzp_1', $workspace, $plan, 'pending')],
    ]])->assertOk();

    $subscription = $workspace->subscriptions()->sole();

    expect($subscription->status)->toBe(SubscriptionStatus::PastDue)
        ->and($subscription->inDunning())->toBeTrue()
        ->and($workspace->fresh()->activeSubscription())->toBeNull();

    Notification::assertSentTo($workspace->owner, PaymentFailedNotification::class);
});

it('ends the subscription on subscription.cancelled', function () {
    Notification::fake();
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    razorpayIncompleteSubscription($workspace, $plan)->forceFill(['status' => SubscriptionStatus::Active])->save();

    postRazorpayWebhook('evt_rzp_cancelled', ['event' => 'subscription.cancelled', 'payload' => [
        'subscription' => ['entity' => razorpaySubscriptionEntity('sub_rzp_1', $workspace, $plan, 'cancelled', ['ended_at' => now()->getTimestamp()])],
    ]])->assertOk();

    expect($workspace->subscriptions()->sole()->status)->toBe(SubscriptionStatus::Canceled)
        ->and($workspace->fresh()->currentPlan()->slug)->toBe('free');

    Notification::assertSentTo($workspace->owner, SubscriptionCanceledNotification::class);
});

it('credits a pack from order.paid and takes the credits back on refund', function () {
    $workspace = razorpayWorkspace();
    $pack = CreditPack::factory()->forWorkspace($workspace)->create(['credits_amount' => 1000, 'checkout_reference' => 'order_rzp_pack']);

    postRazorpayWebhook('evt_rzp_order', ['event' => 'order.paid', 'payload' => [
        'order' => ['entity' => ['id' => 'order_rzp_pack', 'amount_paid' => 900, 'currency' => 'USD', 'notes' => ['type' => 'credit_pack', 'purchase_id' => $pack->id]]],
        'payment' => ['entity' => ['id' => 'pay_rzp_pack', 'amount' => 900]],
    ]])->assertOk();

    expect($pack->fresh()->status)->toBe(CreditPackStatus::Active)
        ->and($pack->fresh()->gateway)->toBe(PaymentGateway::Razorpay)
        ->and($workspace->fresh()->topup_credits)->toBe(1000);

    postRazorpayWebhook('evt_rzp_refund', ['event' => 'refund.processed', 'payload' => [
        'refund' => ['entity' => ['id' => 'rfnd_1', 'payment_id' => 'pay_rzp_pack', 'amount' => 900]],
        'payment' => ['entity' => ['id' => 'pay_rzp_pack', 'amount' => 900, 'amount_refunded' => 900]],
    ]])->assertOk();

    expect($workspace->fresh()->topup_credits)->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Managing a Razorpay subscription
|--------------------------------------------------------------------------
*/

it('cancels a razorpay subscription at the end of its paid cycle', function () {
    $workspace = razorpayWorkspace();
    $plan = razorpayPlan();
    $subscription = razorpayIncompleteSubscription($workspace, $plan);
    $subscription->forceFill(['status' => SubscriptionStatus::Active, 'current_period_ends_at' => now()->addDays(20)])->save();

    Http::fake(['api.razorpay.com/v1/subscriptions/sub_rzp_1/cancel' => Http::response(
        razorpaySubscriptionEntity('sub_rzp_1', $workspace, $plan, 'active', ['current_end' => now()->addDays(20)->getTimestamp()]),
    )]);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/cancel")->assertOk();

    Http::assertSent(fn (Request $request): bool => $request['cancel_at_cycle_end'] === 1);

    $subscription->refresh();

    expect($subscription->onGracePeriod())->toBeTrue()
        ->and($subscription->valid())->toBeTrue();
});

it('says razorpay cannot resume a cancelled subscription or open a billing portal', function () {
    $workspace = razorpayWorkspace();
    $subscription = razorpayIncompleteSubscription($workspace, razorpayPlan());
    $subscription->forceFill(['status' => SubscriptionStatus::Active, 'ends_at' => now()->addDays(5)])->save();
    withBillingCustomer($workspace, 'cust_rzp_acme', PaymentGateway::Razorpay);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/resume")
        ->assertStatus(422)->assertJsonPath('errors.reason', 'unsupported_by_gateway');

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/portal")
        ->assertStatus(422)->assertJsonPath('errors.reason', 'unsupported_by_gateway');

    $this->getJson("/api/v1/workspaces/{$workspace->id}/billing/subscription")
        ->assertJsonPath('data.subscription.capabilities.resume', false)
        ->assertJsonPath('data.subscription.capabilities.billing_portal', false);
});

it('bills a razorpay subscriber overage as an add-on to their next renewal', function () {
    $workspace = razorpayWorkspace();
    $subscription = razorpayIncompleteSubscription($workspace, razorpayPlan());
    $subscription->forceFill(['status' => SubscriptionStatus::Active])->save();
    $period = $workspace->currentUsagePeriod();
    $period->forceFill(['ends_at' => now()->subDay(), 'overage_credits_used' => 5000])->save();

    Http::fake(['api.razorpay.com/v1/subscriptions/sub_rzp_1/addons' => Http::response(['id' => 'ao_rzp_1'])]);

    $result = app(BillOverageCreditsAction::class)->execute($workspace->fresh(), $period);

    expect($result['invoice_id'])->toBe('ao_rzp_1');

    $attempt = OverageInvoiceAttempt::query()->sole();

    expect($attempt->status)->toBe(OverageInvoiceAttemptStatus::Succeeded)
        ->and($attempt->gateway)->toBe(PaymentGateway::Razorpay)
        ->and($attempt->invoice_reference)->toBe('ao_rzp_1');

    Http::assertSent(fn (Request $request): bool => $request['item']['amount'] === $attempt->amount_cents);
});
