<?php

use App\Enums\Billing\PlanGrantSource;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Notifications\Billing\SubscriptionEndingNotification;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Notification;

function endingWorkspace(string $stripeId, $endsAt, ?string $notifiedAt = null): array
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);

    $subscription = Subscription::query()->create([
        'workspace_id' => $workspace->id,
        'type' => 'default',
        'gateway' => 'stripe',
        'gateway_id' => $stripeId,
        'status' => 'active',
        'gateway_price' => 'price_test',
        'ends_at' => $endsAt,
        'ending_notified_at' => $notifiedAt,
    ]);

    return [$workspace, $subscription];
}

it('notifies a workspace whose canceled subscription ends inside the warning window', function () {
    Notification::fake();
    [$workspace] = endingWorkspace('sub_ending', now()->addDays(2));

    $this->artisan('billing:notify-subscription-ending')
        ->expectsOutputToContain('Sent 1 subscription-ending reminder(s)')
        ->assertSuccessful();

    Notification::assertSentTo($workspace->owner, SubscriptionEndingNotification::class);
});

it('reminds only once per subscription', function () {
    Notification::fake();
    [, $subscription] = endingWorkspace('sub_once', now()->addDays(2));

    $this->artisan('billing:notify-subscription-ending')->assertSuccessful();

    expect($subscription->fresh()->ending_notified_at)->not->toBeNull();

    Notification::fake();
    $this->artisan('billing:notify-subscription-ending')
        ->expectsOutputToContain('Sent 0 subscription-ending reminder(s)')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

it('leaves subscriptions that are renewing or ending later alone', function () {
    Notification::fake();
    endingWorkspace('sub_far', now()->addDays(20));
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Renewing']);
    Subscription::query()->create([
        'workspace_id' => $workspace->id,
        'type' => 'default',
        'gateway' => 'stripe',
        'gateway_id' => 'sub_renewing',
        'status' => 'active',
        'gateway_price' => 'price_test',
        'ends_at' => null,
    ]);

    $this->artisan('billing:notify-subscription-ending')
        ->expectsOutputToContain('Sent 0 subscription-ending reminder(s)')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

it('reminds about expiring comped plan time but not referral time', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $plan = Plan::factory()->create(['name' => 'Pro']);

    $comped = PlanGrant::factory()->forWorkspace($workspace)->forPlan($plan)->create([
        'status' => 'active',
        'source' => PlanGrantSource::Manual,
        'expires_at' => now()->addDays(2),
    ]);
    $referral = PlanGrant::factory()->forWorkspace($workspace)->forPlan($plan)->create([
        'status' => 'active',
        'source' => PlanGrantSource::Referral,
        'expires_at' => now()->addDays(2),
    ]);

    $this->artisan('billing:notify-subscription-ending')
        ->expectsOutputToContain('Sent 1 subscription-ending reminder(s)')
        ->assertSuccessful();

    expect($comped->fresh()->expiry_notified_at)->not->toBeNull()
        ->and($referral->fresh()->expiry_notified_at)->toBeNull();
});
