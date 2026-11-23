<?php

use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Passport\Passport;

it('answers 404 on every public route while the public API is off', function () {
    config(['app.public_api_enabled' => false]);

    $this->getJson('/api/public/v1/me')->assertNotFound();
    $this->getJson('/api/public/v1/workflows')->assertNotFound();
    $this->postJson('/api/public/v1/workflows/some-id/runs')->assertNotFound();
});

it('refuses API key management while the public API is off', function () {
    config(['app.public_api_enabled' => false]);

    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    Passport::actingAs($owner);

    $this->getJson("/api/v1/workspaces/{$workspace->id}/api-keys")->assertNotFound();
    $this->postJson("/api/v1/workspaces/{$workspace->id}/api-keys", ['name' => 'CI'])->assertNotFound();
});

it('serves the public routes once the public API is switched on', function () {
    config(['app.public_api_enabled' => true]);

    // 401, not 404: the route exists and asks for an API key.
    $this->getJson('/api/public/v1/me')->assertUnauthorized();
});
