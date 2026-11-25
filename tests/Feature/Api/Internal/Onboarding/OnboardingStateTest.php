<?php

use App\Models\Billing\Plan;
use App\Models\User;

function onboardingTokens(string $email, string $password): array
{
    return test()->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => $password,
    ])->json('data.tokens');
}

it('returns the onboarding state shape with meta', function () {
    Plan::factory()->create(['slug' => 'free', 'is_active' => true]);

    $user = User::factory()->create(['password' => 'Password1!']);
    $tokens = onboardingTokens($user->email, 'Password1!');

    $this->withToken($tokens['access_token'])
        ->getJson('/api/v1/user/onboarding')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'dismissed',
                'discovery_answered',
                'completed',
                'percent',
                'current_step',
                'steps' => [
                    '*' => ['key', 'label', 'description', 'completed'],
                ],
                'meta' => [
                    'workspace_name_suggestion',
                    'workspace_slug_suggestion',
                    'plans',
                    'job_roles',
                    'discovery_sources',
                    'credential_types',
                ],
            ],
        ])
        ->assertJsonPath('data.current_step', 'create_workspace')
        ->assertJsonPath('data.percent', 0)
        ->assertJsonPath('data.completed', false)
        ->assertJsonPath('data.dismissed', false);
});

it('computes percent as completed steps accumulate', function () {
    Plan::factory()->create(['slug' => 'free', 'is_active' => true]);

    $user = User::factory()->create([
        'password' => 'Password1!',
        'job_role' => 'engineering',
    ]);
    $tokens = onboardingTokens($user->email, 'Password1!');

    $response = $this->withToken($tokens['access_token'])
        ->getJson('/api/v1/user/onboarding')
        ->assertOk();

    $steps = collect($response->json('data.steps'));

    expect($steps->pluck('key'))->not->toContain('profile_picture')
        ->and($steps->pluck('key'))->not->toContain('discovery_survey');
    expect($steps->firstWhere('key', 'role_selection')['completed'])->toBeTrue();
    expect($steps->firstWhere('key', 'create_workspace')['completed'])->toBeFalse();
});

it('suggests a workspace name from the first name, with the slug made from it', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace', 'password' => 'Password1!']);
    $tokens = onboardingTokens($user->email, 'Password1!');

    $this->withToken($tokens['access_token'])
        ->getJson('/api/v1/user/onboarding')
        ->assertOk()
        ->assertJsonPath('data.meta.workspace_name_suggestion', "Ada's Workspace")
        ->assertJsonPath('data.meta.workspace_slug_suggestion', 'adas-workspace');
});
