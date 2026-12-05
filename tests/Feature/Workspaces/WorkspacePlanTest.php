<?php

use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->freePlan = Plan::default() ?? Plan::factory()->create(['name' => 'Free', 'slug' => 'free', 'credits_monthly' => 100]);
    $this->user = User::factory()->create();
    Passport::actingAs($this->user);
});

it('labels each listed workspace with its own plan, not the viewer\'s role', function () {
    $service = app(WorkspaceService::class);
    $unpaid = $service->create($this->user, ['name' => 'Unpaid']);
    $paid = $service->create($this->user, ['name' => 'Paid']);
    $business = Plan::factory()->create(['name' => 'Business', 'slug' => 'business', 'credits_monthly' => 46000]);
    PlanGrant::factory()->forWorkspace($paid)->forPlan($business)->active()->create();

    $workspaces = collect($this->getJson('/api/v1/workspaces')->assertOk()->json('data.workspaces'))->keyBy('id');

    expect($workspaces[$paid->id]['plan'])->toBe(['name' => 'Business', 'slug' => 'business', 'is_default' => false])
        ->and($workspaces[$unpaid->id]['plan'])->toBe(['name' => $this->freePlan->name, 'slug' => 'free', 'is_default' => true]);
});

it('includes the plan when showing one workspace', function () {
    $workspace = app(WorkspaceService::class)->create($this->user, ['name' => 'Solo']);

    $this->getJson("/api/v1/workspaces/{$workspace->id}")
        ->assertOk()
        ->assertJsonPath('data.workspace.plan.slug', 'free');
});
