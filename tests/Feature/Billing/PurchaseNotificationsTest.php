<?php

use App\Models\Billing\CreditPack;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Notifications\Billing\CreditPackPurchasedNotification;
use App\Notifications\Billing\PlanPurchasedNotification;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Notification;

/**
 * @return array{0: Workspace, 1: User}
 */
function purchasingWorkspace(string $customerId): array
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    withBillingCustomer($workspace, $customerId);

    Plan::factory()->create(['slug' => 'free', 'credits_monthly' => 100]);
    config(['billing.default_plan' => 'free']);

    return [$workspace, $owner];
}

/**
 * @param  array<string, string>  $metadata
 * @return array<string, mixed>
 */
function checkoutCompleted(string $eventId, string $customerId, array $metadata): array
{
    return [
        'id' => $eventId,
        'type' => 'checkout.session.completed',
        'data' => ['object' => [
            'id' => 'cs_'.$eventId,
            'customer' => $customerId,
            'payment_intent' => 'pi_'.$eventId,
            'metadata' => $metadata,
        ]],
    ];
}

it('notifies the owner in-app when a lifetime plan is purchased', function () {
    Notification::fake();
    [$workspace, $owner] = purchasingWorkspace('cus_buy_plan');
    $plan = Plan::factory()->soldForLifetime()->create(['name' => 'Lifetime Pro', 'credits_monthly' => 25000]);
    $grant = PlanGrant::factory()->forWorkspace($workspace)->forPlan($plan)->create();

    $this->postJson('/api/stripe/webhook', checkoutCompleted('evt_buy_plan', 'cus_buy_plan', [
        'type' => 'plan_grant',
        'plan_grant_id' => $grant->id,
    ]))->assertOk();

    Notification::assertSentTo($owner, PlanPurchasedNotification::class, fn (PlanPurchasedNotification $n) => $n->title === 'Acme is now on the Lifetime Pro plan'
        && $n->data['reference'] === $grant->id);
});

it('notifies the owner in-app when a credit pack is purchased', function () {
    Notification::fake();
    [$workspace, $owner] = purchasingWorkspace('cus_buy_pack');
    $pack = CreditPack::factory()->forWorkspace($workspace)->create(['credits_amount' => 5000]);

    $this->postJson('/api/stripe/webhook', checkoutCompleted('evt_buy_pack', 'cus_buy_pack', [
        'type' => 'credit_pack',
        'credit_pack_id' => (string) $pack->id,
    ]))->assertOk();

    Notification::assertSentTo($owner, CreditPackPurchasedNotification::class, fn (CreditPackPurchasedNotification $n) => $n->title === '5,000 credits added to Acme');
});

it('notifies the owner when a new subscription starts', function () {
    Notification::fake();
    [$workspace, $owner] = purchasingWorkspace('cus_buy_sub');
    Plan::factory()->create(['name' => 'Pro', 'stripe_price_id_monthly' => 'price_pro_monthly']);
    Subscription::query()->create([
        'workspace_id' => $workspace->id,
        'type' => 'default',
        'gateway' => 'stripe',
        'gateway_id' => 'sub_buy_1',
        'status' => 'active',
        'gateway_price' => 'price_pro_monthly',
    ]);

    $this->postJson('/api/stripe/webhook', [
        'id' => 'evt_buy_sub',
        'type' => 'customer.subscription.created',
        'data' => ['object' => [
            'id' => 'sub_buy_1',
            'customer' => 'cus_buy_sub',
            'status' => 'active',
            'items' => ['data' => [['price' => ['id' => 'price_pro_monthly']]]],
        ]],
    ])->assertOk();

    Notification::assertSentTo($owner, PlanPurchasedNotification::class, fn (PlanPurchasedNotification $n) => $n->data['reference'] === 'sub_buy_1');
});
