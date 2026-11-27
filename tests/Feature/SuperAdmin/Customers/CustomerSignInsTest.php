<?php

use App\Enums\Auth\AuthEvent;
use App\Enums\SuperAdmin\SuperAdminRole;
use App\Models\Auth\AuthEventLog;
use App\Models\SuperAdmin\SuperAdminAuditLog;
use App\Models\User;

beforeEach(function () {
    $this->admin = superAdmin(SuperAdminRole::Support);
    $this->headers = superAdminHeaders($this->admin);
    $this->customer = User::factory()->create();
});

it('lists a customer\'s sign-ins newest first with a 30-day summary, and audits the read', function () {
    AuthEventLog::factory()->for($this->customer)->create(['ip_address' => '203.0.113.1', 'created_at' => now()->subDays(40)]);
    AuthEventLog::factory()->for($this->customer)->create(['ip_address' => '203.0.113.2', 'context' => ['new_device' => true], 'created_at' => now()->subDays(2)]);
    AuthEventLog::factory()->for($this->customer)->event(AuthEvent::LoginFailed)->create(['ip_address' => '198.51.100.9', 'created_at' => now()->subDay()]);
    AuthEventLog::factory()->create(['created_at' => now()]);

    $response = $this->withHeaders($this->headers)->getJson(saUrl("users/{$this->customer->id}/sign-ins"))->assertOk();

    expect(collect($response->json('data.events'))->pluck('event')->all())->toBe(['login_failed', 'logged_in', 'logged_in'])
        ->and($response->json('data.events.0'))->toMatchArray(['label' => 'Failed sign-in attempt', 'failed' => true, 'ip_address' => '198.51.100.9'])
        ->and($response->json('data.events.1.new_device'))->toBeTrue()
        ->and($response->json('data.summary'))->toMatchArray(['sign_ins_30d' => 1, 'failed_30d' => 1, 'ip_addresses_30d' => 2, 'new_devices_30d' => 1])
        ->and($response->json('data.summary.last_signed_in_at'))->not->toBeNull()
        ->and($response->json('data.meta.total'))->toBe(3)
        ->and(SuperAdminAuditLog::query()->where('action', 'users.sign_ins_viewed')->where('subject_id', $this->customer->id)->exists())->toBeTrue();
});

it('filters by event and refuses an unknown one', function () {
    AuthEventLog::factory()->for($this->customer)->create();
    AuthEventLog::factory()->for($this->customer)->event(AuthEvent::PasswordChanged)->create();

    $this->withHeaders($this->headers)->getJson(saUrl("users/{$this->customer->id}/sign-ins?events[]=password_changed"))
        ->assertOk()
        ->assertJsonCount(1, 'data.events')
        ->assertJsonPath('data.events.0.event', 'password_changed');

    $this->withHeaders($this->headers)->getJson(saUrl("users/{$this->customer->id}/sign-ins?events[]=teleported"))
        ->assertUnprocessable();
});

it('answers 404 for a user that does not exist', function () {
    $this->withHeaders($this->headers)->getJson(saUrl('users/'.fake()->uuid().'/sign-ins'))->assertNotFound();
});
