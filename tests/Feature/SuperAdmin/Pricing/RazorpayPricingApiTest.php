<?php

use App\Enums\SuperAdmin\SuperAdminRole;
use App\Models\Billing\Plan;
use App\Models\Billing\PricingChangeLog;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay Plans behind each paid plan's recurring intervals: created from
 * Super Admin, linked by hand, and unlinked whenever the plan's price moves
 * away from what the Razorpay Plan charges.
 */
beforeEach(function () {
    configureGateways(['razorpay' => true]);

    $this->finance = superAdmin(SuperAdminRole::Finance);
    $this->headers = superAdminHeaders($this->finance);
    $this->stripe = fakePricingStripe();

    $this->plan = Plan::factory()->withoutLifetime()->create([
        'name' => 'Pro',
        'slug' => 'pro',
        'stripe_product_id' => 'prod_pro',
        'stripe_price_id_monthly' => 'price_old_monthly',
        'price_monthly' => 2900,
        'price_quarterly' => 0,
        'price_yearly' => 29000,
        'price_lifetime' => 0,
    ]);
});

it('creates the razorpay plans a plan is missing', function () {
    Http::fake(['api.razorpay.com/v1/plans' => Http::sequence()
        ->push(['id' => 'plan_rzp_monthly'])
        ->push(['id' => 'plan_rzp_yearly'])]);

    $this->withHeaders($this->headers)
        ->postJson(saUrl("pricing/plans/{$this->plan->id}/razorpay/sync"), stepUp($this->finance, ['reason' => 'Launching Razorpay']))
        ->assertOk()
        ->assertJsonPath('data.plans.monthly', 'created')
        ->assertJsonPath('data.plans.quarterly', 'unpriced')
        ->assertJsonPath('data.plans.yearly', 'created');

    $plan = $this->plan->fresh();

    expect($plan->razorpay_plan_id_monthly)->toBe('plan_rzp_monthly')
        ->and($plan->razorpay_plan_id_yearly)->toBe('plan_rzp_yearly')
        ->and($plan->razorpay_plan_id_quarterly)->toBeNull()
        ->and(PricingChangeLog::query()->where('action', 'razorpay_synced')->exists())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request['period'] === 'monthly'
        && $request['interval'] === 1
        && $request['item']['amount'] === 2900
        && $request['item']['currency'] === 'USD');
    Http::assertSent(fn (Request $request): bool => $request['period'] === 'yearly' && $request['item']['amount'] === 29000);
});

it('only reports on a dry run', function () {
    Http::fake();

    $this->withHeaders($this->headers)
        ->postJson(saUrl("pricing/plans/{$this->plan->id}/razorpay/sync"), ['dry_run' => true])
        ->assertOk()
        ->assertJsonPath('data.applied', false)
        ->assertJsonPath('data.plans.monthly', 'missing');

    Http::assertNothingSent();
    expect($this->plan->fresh()->razorpay_plan_id_monthly)->toBeNull();
});

it('replaces a razorpay plan whose amount no longer matches the price', function () {
    $this->plan->forceFill(['razorpay_plan_id_monthly' => 'plan_rzp_stale'])->save();

    Http::fake([
        'api.razorpay.com/v1/plans/plan_rzp_stale' => Http::response(['id' => 'plan_rzp_stale', 'item' => ['amount' => 1900, 'currency' => 'USD']]),
        'api.razorpay.com/v1/plans' => Http::sequence()->push(['id' => 'plan_rzp_fresh'])->push(['id' => 'plan_rzp_yearly']),
    ]);

    $this->withHeaders($this->headers)
        ->postJson(saUrl("pricing/plans/{$this->plan->id}/razorpay/sync"), stepUp($this->finance, ['reason' => 'Price drift']))
        ->assertOk()
        ->assertJsonPath('data.plans.monthly', 'created');

    expect($this->plan->fresh()->razorpay_plan_id_monthly)->toBe('plan_rzp_fresh');
});

it('links razorpay plans created by hand after checking their amount', function () {
    Http::fake([
        'api.razorpay.com/v1/plans/plan_RzpOk01' => Http::response(['id' => 'plan_RzpOk01', 'item' => ['amount' => 2900, 'currency' => 'USD']]),
        'api.razorpay.com/v1/plans/plan_RzpWrong01' => Http::response(['id' => 'plan_RzpWrong01', 'item' => ['amount' => 100, 'currency' => 'USD']]),
    ]);

    $url = saUrl("pricing/plans/{$this->plan->id}/razorpay");

    $this->withHeaders($this->headers)
        ->putJson($url, stepUp($this->finance, ['plans' => ['monthly' => 'plan_RzpOk01'], 'reason' => 'Created in the dashboard']))
        ->assertOk()
        ->assertJsonPath('data.razorpay.plans.monthly', 'plan_RzpOk01');

    $this->withHeaders($this->headers)
        ->putJson($url, stepUp($this->finance, ['plans' => ['yearly' => 'plan_RzpWrong01'], 'reason' => 'Created in the dashboard']))
        ->assertStatus(422);

    expect($this->plan->fresh()->razorpay_plan_id_yearly)->toBeNull();
});

it('takes an interval off sale on razorpay when its price changes', function () {
    $this->plan->forceFill(['razorpay_plan_id_monthly' => 'plan_rzp_monthly'])->save();

    $this->withHeaders($this->headers)
        ->putJson(saUrl("pricing/plans/{$this->plan->id}/prices"), stepUp($this->finance, ['prices' => ['monthly' => 3900]]))
        ->assertOk();

    expect($this->plan->fresh()->razorpay_plan_id_monthly)->toBeNull();
});

it('reports every payment gateway and what depends on it', function () {
    $this->withHeaders($this->headers)->getJson(saUrl('billing/gateways'))
        ->assertOk()
        ->assertJsonPath('data.payments_enabled', true)
        ->assertJsonPath('data.gateways.0.id', 'stripe')
        ->assertJsonPath('data.gateways.0.accepting_payments', true)
        ->assertJsonPath('data.gateways.1.id', 'razorpay')
        ->assertJsonPath('data.gateways.1.accepting_payments', true)
        ->assertJsonPath('data.gateways.1.webhook_configured', true)
        ->assertJsonPath('data.gateways.1.capabilities.billing_portal', false);
});
