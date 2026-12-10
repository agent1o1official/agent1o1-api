<?php

use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Enums\NodeRunStatus;
use App\Broadcasting\Channels;
use App\Events\Runs\NodeRunStateChanged;
use App\Events\Runs\RunStateChanged;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;

/**
 * The private channel names an event would be sent on.
 *
 * @return list<string>
 */
function channelNamesOf(object $event): array
{
    return array_map(fn ($channel): string => (string) $channel, $event->broadcastOn());
}

it('skips a step state that a newer one replaced before its job ran', function () {
    $nodeRun = NodeRun::factory()->create(['status' => NodeRunStatus::Running]);

    $running = new NodeRunStateChanged($nodeRun);
    $running->emittedAt -= 1000;

    $nodeRun->forceFill(['status' => NodeRunStatus::Completed]);
    $completed = new NodeRunStateChanged($nodeRun);

    expect(channelNamesOf($running))->toBe([])
        ->and(channelNamesOf(unserialize(serialize($running))))->toBe([])
        ->and(channelNamesOf($completed))->toBe(['private-'.Channels::run($nodeRun->run)]);
});

it('always sends a step that reached a terminal state, even when newer ones followed', function () {
    $nodeRun = NodeRun::factory()->completed()->create();

    $completed = new NodeRunStateChanged($nodeRun);
    $completed->emittedAt -= 1000;

    new NodeRunStateChanged($nodeRun);

    expect(channelNamesOf($completed))->toBe(['private-'.Channels::run($nodeRun->run)]);
});

it('sends a step state when nothing newer was emitted for that step', function () {
    $nodeRun = NodeRun::factory()->create(['status' => NodeRunStatus::Running]);
    $other = NodeRun::factory()->forRun($nodeRun->run)->create(['status' => NodeRunStatus::Running]);

    $running = new NodeRunStateChanged($nodeRun);
    new NodeRunStateChanged($other);

    expect(channelNamesOf($running))->toBe(['private-'.Channels::run($nodeRun->run)]);
});

it('skips a superseded run state but not a finished one', function () {
    $run = Run::factory()->create(['status' => RunStatus::Running]);

    $running = new RunStateChanged($run);
    $running->emittedAt -= 1000;

    $run->forceFill(['status' => RunStatus::Completed]);
    $completed = new RunStateChanged($run);
    $completed->emittedAt -= 500;

    new RunStateChanged($run);

    expect(channelNamesOf($running))->toBe([])
        ->and(channelNamesOf($completed))->toHaveCount(2);
});
