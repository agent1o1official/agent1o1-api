<?php

use App\Broadcasting\SignalEvent;
use App\Broadcasting\StateEvent;
use App\Broadcasting\StreamEvent;
use App\Events\Agents\AgentTurnDelta;
use App\Events\Pages\PageActivity;
use App\Events\Runs\RunStateChanged;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/**
 * Every broadcast event class under `app/Events`.
 *
 * @return list<class-string<ShouldBroadcast>>
 */
function broadcastEventClasses(): array
{
    return collect(glob(app_path('Events/*/*.php')))
        ->map(fn (string $file): string => 'App\\Events\\'.str_replace(['/', '.php'], ['\\', ''], substr($file, strlen(app_path('Events/')))))
        ->filter(fn (string $class): bool => is_subclass_of($class, ShouldBroadcast::class))
        ->values()
        ->all();
}

it('finds the broadcast events to check', function () {
    expect(broadcastEventClasses())->toContain(
        RunStateChanged::class,
        AgentTurnDelta::class,
        PageActivity::class,
    );
});

it('builds every broadcast event on exactly one kind', function () {
    $misfits = collect(broadcastEventClasses())
        ->reject(fn (string $class): bool => collect([StateEvent::class, StreamEvent::class, SignalEvent::class])
            ->filter(fn (string $kind): bool => is_subclass_of($class, $kind))
            ->count() === 1)
        ->values()
        ->all();

    expect($misfits)->toBe([]);
});

it('rescues every broadcast event, so an unreachable broadcaster is reported rather than thrown', function () {
    $unrescued = collect(broadcastEventClasses())
        ->reject(fn (string $class): bool => is_subclass_of($class, ShouldRescue::class))
        ->values()
        ->all();

    expect($unrescued)->toBe([]);
});

it('queues only state events and sends streams and signals immediately', function () {
    $mismatched = collect(broadcastEventClasses())
        ->reject(fn (string $class): bool => is_subclass_of($class, ShouldBroadcastNow::class)
            ? is_subclass_of($class, StreamEvent::class) || is_subclass_of($class, SignalEvent::class)
            : is_subclass_of($class, StateEvent::class))
        ->values()
        ->all();

    expect($mismatched)->toBe([]);
});

it('never spells out a channel name inside an event', function () {
    $inline = collect(glob(app_path('Events/*/*.php')))
        ->filter(fn (string $file): bool => preg_match('/new\s+(Private|Presence)?Channel\(\s*[\'"]|[\'"]workspaces\./', (string) file_get_contents($file)) === 1)
        ->map(fn (string $file): string => basename($file))
        ->values()
        ->all();

    expect($inline)->toBe([]);
});
