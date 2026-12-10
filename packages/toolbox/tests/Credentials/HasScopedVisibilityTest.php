<?php

use Agent1o1\Toolbox\Credentials\ConnectorCredentialScope;
use Agent1o1\Toolbox\Tests\Credentials\Fixtures\ScopedCredential;
use Agent1o1\Toolbox\Tests\TestCase;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class);

beforeEach(function () {
    Schema::create('scoped_credentials', function (Blueprint $table) {
        $table->id();
        $table->string('workspace_id');
        $table->string('provider');
        $table->string('scope');
        $table->string('created_by')->nullable();
        $table->boolean('is_default')->default(false);
    });

    $this->credential = fn (array $attributes = []): ScopedCredential => ScopedCredential::query()->create([
        'workspace_id' => 'workspace-1',
        'provider' => 'openai',
        'scope' => ConnectorCredentialScope::Team,
        'created_by' => 'alice',
        ...$attributes,
    ]);
});

it('shows a team credential to every member and a personal one only to whoever added it', function () {
    $alice = new GenericUser(['id' => 'alice']);
    $bob = new GenericUser(['id' => 'bob']);
    $team = ($this->credential)();
    $personal = ($this->credential)(['scope' => ConnectorCredentialScope::Personal]);

    expect($team->isVisibleTo($bob))->toBeTrue()
        ->and($personal->isVisibleTo($bob))->toBeFalse()
        ->and($personal->isVisibleTo($alice))->toBeTrue()
        ->and(ScopedCredential::query()->visibleTo($bob)->pluck('id')->all())->toBe([$team->id])
        ->and(ScopedCredential::query()->visibleTo($alice)->pluck('id')->all())->toBe([$team->id, $personal->id]);
});

it('keeps one default per workspace, provider and scope', function () {
    $current = ($this->credential)(['is_default' => true]);
    $next = ($this->credential)();
    $otherProvider = ($this->credential)(['provider' => 'anthropic', 'is_default' => true]);
    $otherWorkspace = ($this->credential)(['workspace_id' => 'workspace-2', 'is_default' => true]);
    $personal = ($this->credential)(['scope' => ConnectorCredentialScope::Personal, 'is_default' => true]);

    expect($next->groupHasDefault())->toBeTrue();

    $next->markAsDefault();

    expect($next->fresh()->is_default)->toBeTrue()
        ->and($current->fresh()->is_default)->toBeFalse()
        ->and($otherProvider->fresh()->is_default)->toBeTrue()
        ->and($otherWorkspace->fresh()->is_default)->toBeTrue()
        ->and($personal->fresh()->is_default)->toBeTrue();
});
