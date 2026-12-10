<?php

use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use App\Actions\Billing\DeductCreditsAction;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Billing\Plan;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workspaces\Workspace;
use App\Notifications\Billing\CreditsExhaustedNotification;
use App\Notifications\Billing\CreditsLowNotification;
use App\Services\Billing\UpgradeSuggestion;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;

function upgradeWorkspace(int $creditsUsed = 0, int $freeCredits = 100): Workspace
{
    Plan::factory()->create(['slug' => 'free', 'name' => 'Free', 'tier' => 1, 'credits_monthly' => $freeCredits]);
    config(['billing.default_plan' => 'free']);

    $workspace = app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Acme']);
    $workspace->currentUsagePeriod()->update(['credits_limit' => $freeCredits]);

    if ($creditsUsed > 0) {
        $workspace->currentUsagePeriod()->increment('credits_used', $creditsUsed);
    }

    return $workspace->fresh();
}

function sellablePlan(string $name, int $tier, int $credits, int $priceMonthly, array $attributes = []): Plan
{
    return Plan::factory()->create(array_merge([
        'name' => $name,
        'slug' => strtolower($name),
        'tier' => $tier,
        'credits_monthly' => $credits,
        'price_monthly' => $priceMonthly,
        'stripe_price_id_monthly' => 'price_'.strtolower($name).'_monthly',
        'enabled_intervals' => null,
        'is_active' => true,
        'is_public' => true,
    ], $attributes));
}

it('suggests the cheapest plan above the current one', function () {
    $workspace = upgradeWorkspace();
    sellablePlan('Pro', 3, 5000, 4900);
    sellablePlan('Starter', 2, 1000, 1900);

    $suggestion = app(UpgradeSuggestion::class)->for($workspace);

    expect($suggestion)->toMatchArray([
        'slug' => 'starter',
        'name' => 'Starter',
        'credits_monthly' => 1000,
        'credit_multiplier' => 10.0,
        'interval' => 'monthly',
        'price_cents' => 1900,
    ])->and($suggestion['path'])->toBe("/{$workspace->id}/settings/billing/plans?upgrade=starter");
});

it('skips plans a customer cannot buy', function () {
    $workspace = upgradeWorkspace();
    sellablePlan('Hidden', 2, 1000, 1900, ['is_public' => false]);
    sellablePlan('Retired', 2, 1500, 2900, ['archived_at' => now()]);
    sellablePlan('Off', 2, 1800, 3900, ['is_active' => false]);
    sellablePlan('Unpriced', 2, 1900, 3900, ['stripe_price_id_monthly' => null, 'stripe_price_id_quarterly' => null, 'stripe_price_id_yearly' => null]);
    sellablePlan('Pro', 3, 5000, 4900);

    expect(app(UpgradeSuggestion::class)->for($workspace)['slug'])->toBe('pro');
});

it('suggests nothing when the workspace is already on the top plan', function () {
    $workspace = upgradeWorkspace();

    expect(app(UpgradeSuggestion::class)->for($workspace))->toBeNull();
});

it('puts the upgrade offer in the credits-low notification', function () {
    Notification::fake();
    $workspace = upgradeWorkspace();
    sellablePlan('Starter', 2, 1000, 1900);

    app(DeductCreditsAction::class)->execute($workspace, CreditTransactionType::NodeRun, 1, 80);

    Notification::assertSentTo($workspace->owner, CreditsLowNotification::class, fn (CreditsLowNotification $n): bool => $n->data['upgrade']['slug'] === 'starter'
        && str_contains($n->body, 'Upgrade to Starter for 1,000 credits a month (10x what you have now), from $19/monthly.'));
});

it('puts the upgrade offer in the out-of-credits notification', function () {
    Notification::fake();
    $workspace = upgradeWorkspace(creditsUsed: 100);
    sellablePlan('Starter', 2, 1000, 1900);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();
    $workflow->replaceGraph([
        'nodes' => [['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]]],
        'edges' => [],
    ]);
    $workflow->publishVersion(publisher: $workspace->owner);

    expect(fn () => app(StartWorkflowRunAction::class)->execute($workflow->fresh()))->toThrow(Exception::class);

    Notification::assertSentTo($workspace->owner, CreditsExhaustedNotification::class, fn (CreditsExhaustedNotification $n): bool => $n->data['upgrade']['slug'] === 'starter'
        && str_contains($n->body, 'Upgrade to Starter'));
});

it('leaves the notifications as they were when there is nothing to upgrade to', function () {
    Notification::fake();
    $workspace = upgradeWorkspace();

    app(DeductCreditsAction::class)->execute($workspace, CreditTransactionType::NodeRun, 1, 80);

    Notification::assertSentTo($workspace->owner, CreditsLowNotification::class, fn (CreditsLowNotification $n): bool => $n->data['upgrade'] === null
        && ! str_contains($n->body, 'Upgrade to'));
});

it('returns the upgrade offer in the 402 when a run is refused', function () {
    $workspace = upgradeWorkspace(creditsUsed: 100);
    sellablePlan('Starter', 2, 1000, 1900);
    $workflow = Workflow::factory()->forWorkspace($workspace)->create();
    $workflow->replaceGraph([
        'nodes' => [['key' => 'a', 'type' => 'transform', 'config' => ['mapping' => []]]],
        'edges' => [],
    ]);
    $workflow->publishVersion(publisher: $workspace->owner);

    Passport::actingAs($workspace->owner);

    $this->postJson("/api/v1/workspaces/{$workspace->id}/workflows/{$workflow->id}/runs")
        ->assertStatus(402)
        ->assertJsonPath('errors.code', 'insufficient_credits')
        ->assertJsonPath('errors.upgrade.slug', 'starter')
        ->assertJsonPath('errors.upgrade.price_cents', 1900);
});
