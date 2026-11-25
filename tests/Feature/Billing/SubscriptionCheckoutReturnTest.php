<?php

use App\Models\Billing\Plan;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Passport\Passport;
use Stripe\Checkout\Session as StripeCheckoutSession;
use Stripe\Customer as StripeCustomer;
use Stripe\StripeClient;

/**
 * Where Stripe Checkout sends the buyer back. A checkout started from the
 * onboarding wizard returns to it, so the buyer finishes the steps after the
 * plan; any other checkout returns to billing. The destination is a fixed
 * name, never a URL from the request, so this cannot become an open redirect.
 */
function stubStripeSubscriptionCheckout(): object
{
    $sessions = new class
    {
        /** @var array<string, mixed>|null */
        public ?array $received = null;

        public function create(array $params = [], $opts = null): StripeCheckoutSession
        {
            $this->received = $params;

            return StripeCheckoutSession::constructFrom(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/test']);
        }
    };

    $customers = new class
    {
        public function retrieve(string $id, $params = null, $opts = null): StripeCustomer
        {
            return StripeCustomer::constructFrom(['id' => $id]);
        }
    };

    $checkout = new class($sessions)
    {
        public function __construct(public object $sessions) {}
    };

    app()->bind(StripeClient::class, fn (): object => new class($checkout, $customers)
    {
        public function __construct(public object $checkout, public object $customers) {}
    });

    return $sessions;
}

function checkoutReturnWorkspace(): Workspace
{
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $workspace->forceFill(['stripe_id' => 'cus_acme'])->save();

    Passport::actingAs($owner);

    return $workspace;
}

it('returns a checkout started from onboarding to the onboarding wizard', function () {
    config(['app.frontend_url' => 'https://app.example.com']);
    $workspace = checkoutReturnWorkspace();
    $plan = Plan::factory()->create();
    $sessions = stubStripeSubscriptionCheckout();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
        'return_to' => 'onboarding',
    ])->assertOk()->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/test');

    expect($sessions->received['success_url'])->toBe('https://app.example.com/onboarding?step=choose_plan&checkout=success')
        ->and($sessions->received['cancel_url'])->toBe('https://app.example.com/onboarding?step=choose_plan&checkout=cancel');
});

it('returns any other checkout to billing', function () {
    config(['app.frontend_url' => 'https://app.example.com']);
    $workspace = checkoutReturnWorkspace();
    $plan = Plan::factory()->create();
    $sessions = stubStripeSubscriptionCheckout();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
    ])->assertOk();

    expect($sessions->received['success_url'])->toBe("https://app.example.com/workspaces/{$workspace->slug}/billing?checkout=success");
});

it('refuses a return destination it does not know', function () {
    $workspace = checkoutReturnWorkspace();
    $plan = Plan::factory()->create();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/billing/subscription/checkout", [
        'plan_id' => $plan->id,
        'interval' => 'monthly',
        'return_to' => 'https://evil.example.com',
    ])->assertUnprocessable()->assertJsonValidationErrors('return_to');
});
