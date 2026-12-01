<?php

use App\Enums\Billing\PaymentGateway;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\GatewayManager;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Stripe\Checkout\Session as StripeCheckoutSession;

/**
 * Which gateway a purchase goes through is decided by the env switches
 * (`STRIPE_ENABLED`, `RAZORPAY_ENABLED`) and the keys present: both on lets
 * the customer choose, one on is used automatically, both off disables
 * purchases without hiding the plans.
 */
function gatewayWorkspace(): Workspace
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    withBillingCustomer($workspace, 'cus_gateway');

    Passport::actingAs($owner);

    return $workspace;
}

function stubStripeCheckoutSession(): object
{
    $sessions = new class
    {
        /** @var array<string, mixed>|null */
        public ?array $received = null;

        public function create(array $params = [], $opts = null): StripeCheckoutSession
        {
            $this->received = $params;

            return StripeCheckoutSession::constructFrom(['id' => 'cs_gateway', 'url' => 'https://checkout.stripe.com/c/gateway']);
        }
    };

    fakeStripeClient(['checkout' => new class($sessions)
    {
        public function __construct(public object $sessions) {}
    }]);

    return $sessions;
}

function fakeRazorpaySubscriptionCreate(string $id = 'sub_rzp_gateway'): void
{
    Http::fake([
        'api.razorpay.com/v1/subscriptions' => Http::response([
            'id' => $id,
            'entity' => 'subscription',
            'plan_id' => 'plan_rzp_monthly',
            'status' => 'created',
            'notes' => [],
        ]),
    ]);
}

it('offers both gateways when both are on, with the configured default', function () {
    configureGateways(['stripe' => true, 'razorpay' => true], default: 'razorpay');
    $workspace = gatewayWorkspace();

    $this->getJson("/api/v1/workspaces/{$workspace->id}/billing/plans")
        ->assertOk()
        ->assertJsonPath('data.payments.enabled', true)
        ->assertJsonPath('data.payments.default_gateway', 'razorpay')
        ->assertJsonPath('data.payments.gateways.0.id', 'stripe')
        ->assertJsonPath('data.payments.gateways.0.checkout_flow', 'redirect')
        ->assertJsonPath('data.payments.gateways.1.id', 'razorpay')
        ->assertJsonPath('data.payments.gateways.1.checkout_flow', 'modal');
});

it('offers only the gateway that is on', function (array $switches, string $only) {
    configureGateways($switches);
    $workspace = gatewayWorkspace();

    $response = $this->getJson("/api/v1/workspaces/{$workspace->id}/billing/plans")->assertOk();

    expect(array_column($response->json('data.payments.gateways'), 'id'))->toBe([$only])
        ->and($response->json('data.payments.default_gateway'))->toBe($only);
})->with([
    'stripe only' => [['stripe' => true, 'razorpay' => false], 'stripe'],
    'razorpay only' => [['stripe' => false, 'razorpay' => true], 'razorpay'],
]);

it('keeps showing plans but sells nothing when every gateway is off', function () {
    configureGateways(['stripe' => false, 'razorpay' => false]);
    Plan::factory()->create(['name' => 'Pro']);
    $workspace = gatewayWorkspace();

    $response = $this->getJson("/api/v1/workspaces/{$workspace->id}/billing/plans")
        ->assertOk()
        ->assertJsonPath('data.payments.enabled', false)
        ->assertJsonPath('data.payments.default_gateway', null)
        ->assertJsonPath('data.payments.gateways', []);

    $plan = collect($response->json('data.plans'))->firstWhere('name', 'Pro');

    expect($plan['available_intervals'])->toBe([])
        ->and($plan['offered_intervals'])->toContain('monthly');
});

it('refuses a checkout with payments_unavailable when every gateway is off', function () {
    configureGateways(['stripe' => false, 'razorpay' => false]);
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertStatus(503)->assertJsonPath('errors.reason', 'payments_unavailable');
});

it('refuses a credit pack checkout with payments_unavailable when every gateway is off', function () {
    configureGateways(['stripe' => false, 'razorpay' => false]);
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->create(['features' => ['credit_packs' => true]]);
    PlanGrant::factory()->forWorkspace($workspace)->forPlan($plan)->active()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/credit-packs/checkout", ['pack_key' => 'small'])
        ->assertStatus(503)
        ->assertJsonPath('errors.reason', 'payments_unavailable');
});

it('refuses a gateway that is switched off while another is on', function () {
    configureGateways(['stripe' => true, 'razorpay' => false]);
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->onRazorpay()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
        'gateway' => 'razorpay',
    ])->assertStatus(422)
        ->assertJsonPath('errors.reason', 'gateway_unavailable')
        ->assertJsonPath('errors.gateway', 'razorpay');
});

it('does not offer a gateway that is switched on but missing its keys', function () {
    config([
        'payments.gateways.razorpay.enabled' => true,
        'payments.gateways.razorpay.key_id' => null,
        'payments.gateways.razorpay.key_secret' => null,
    ]);

    expect(app(GatewayManager::class)->available())->toBe([PaymentGateway::Stripe]);
});

it('checks out through the gateway the customer picked', function () {
    configureGateways(['stripe' => true, 'razorpay' => true], default: 'stripe');
    fakeRazorpaySubscriptionCreate();
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->onRazorpay()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
        'gateway' => 'razorpay',
    ])->assertOk()
        ->assertJsonPath('data.checkout.gateway', 'razorpay')
        ->assertJsonPath('data.checkout.flow', 'modal')
        ->assertJsonPath('data.checkout.options.subscription_id', 'sub_rzp_gateway')
        ->assertJsonPath('data.checkout_url', null);
});

it('uses the default gateway when the customer picked none', function () {
    configureGateways(['stripe' => true, 'razorpay' => true], default: 'stripe');
    $sessions = stubStripeCheckoutSession();
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->onRazorpay()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertOk()
        ->assertJsonPath('data.checkout.gateway', 'stripe')
        ->assertJsonPath('data.checkout.flow', 'redirect')
        ->assertJsonPath('data.checkout.url', 'https://checkout.stripe.com/c/gateway')
        ->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/gateway');

    expect($sessions->received['line_items'][0]['price'])->toBe($plan->stripe_price_id_monthly)
        ->and($sessions->received['subscription_data']['metadata']['plan_id'])->toBe($plan->id);
});

it('falls back to the only gateway that is on', function () {
    configureGateways(['stripe' => false, 'razorpay' => true], default: 'stripe');
    fakeRazorpaySubscriptionCreate();
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->onRazorpay()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertOk()->assertJsonPath('data.checkout.gateway', 'razorpay');
});

it('sells through another gateway when the default has no price for the plan', function () {
    configureGateways(['stripe' => true, 'razorpay' => true], default: 'stripe');
    fakeRazorpaySubscriptionCreate();
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->onRazorpay()->create(['stripe_price_id_monthly' => null]);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertOk()->assertJsonPath('data.checkout.gateway', 'razorpay');
});

it('keeps a plan change on the gateway that already bills the workspace', function () {
    configureGateways(['stripe' => true, 'razorpay' => true]);
    $plan = Plan::factory()->onRazorpay()->create();
    $workspace = subscribeWorkspaceTo($plan);
    Passport::actingAs($workspace->owner);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'yearly',
        'gateway' => 'razorpay',
    ])->assertStatus(422);
});

it('refuses a plan change while the subscription gateway is switched off', function () {
    configureGateways(['stripe' => false, 'razorpay' => true]);
    $plan = Plan::factory()->onRazorpay()->create();
    $workspace = subscribeWorkspaceTo($plan);
    Passport::actingAs($workspace->owner);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'yearly',
    ])->assertStatus(422)->assertJsonPath('errors.reason', 'gateway_unavailable');
});

it('tells the client what the subscription gateway can do', function () {
    $plan = Plan::factory()->create();
    $workspace = subscribeWorkspaceTo($plan);
    Passport::actingAs($workspace->owner);

    $this->getJson("/api/v1/workspaces/{$workspace->id}/billing/subscription")
        ->assertOk()
        ->assertJsonPath('data.subscription.gateway', 'stripe')
        ->assertJsonPath('data.subscription.status', 'active')
        ->assertJsonPath('data.subscription.accepts_changes', true)
        ->assertJsonPath('data.subscription.capabilities.billing_portal', true)
        ->assertJsonPath('data.subscription.capabilities.resume', true);
});

it('validates the requested gateway', function () {
    $workspace = gatewayWorkspace();
    $plan = Plan::factory()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
        'gateway' => 'paypal',
    ])->assertUnprocessable()->assertJsonValidationErrors('gateway');
});
