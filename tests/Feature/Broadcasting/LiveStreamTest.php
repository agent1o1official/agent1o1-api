<?php

use App\Broadcasting\LiveStream;
use App\Broadcasting\PayloadSize;
use App\Broadcasting\StreamEvent;
use App\Broadcasting\StreamReplay;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;

/**
 * A stream event with no models behind it: `$name` on the wire, carrying
 * `$data`.
 *
 * @param  array<string, mixed>  $data
 */
function liveStreamEvent(string $name, array $data = []): StreamEvent
{
    return new class($name, $data) extends StreamEvent
    {
        /**
         * @param  array<string, mixed>  $data
         */
        public function __construct(public string $name, public array $data) {}

        /**
         * @return array<int, Channel>
         */
        protected function channels(): array
        {
            return [new Channel('live-stream-test')];
        }

        /**
         * @return array<string, mixed>
         */
        protected function payload(): array
        {
            return $this->data;
        }

        public function broadcastAs(): string
        {
            return $this->name;
        }
    };
}

function openLiveStream(string $id = 'test:1'): LiveStream
{
    return LiveStream::open(
        $id,
        text: fn (string $chunk): StreamEvent => liveStreamEvent('text', ['text' => $chunk]),
        reasoning: fn (string $chunk): StreamEvent => liveStreamEvent('reasoning', ['text' => $chunk]),
    );
}

/**
 * @return list<array{seq: int, event: string, data: array<string, mixed>}>
 */
function replayedEvents(string $id = 'test:1', int $afterSeq = 0): array
{
    return app(StreamReplay::class)->since($id, $afterSeq)['events'];
}

it('batches text into far fewer events than deltas, losing nothing', function () {
    $live = openLiveStream();

    foreach (range(1, 1000) as $ignored) {
        $live->text('a');
    }

    $live->finish();

    $events = collect(replayedEvents());

    expect($events->count())->toBeLessThan(50)
        ->and($events->pluck('data.text')->implode(''))->toBe(str_repeat('a', 1000));
});

it('numbers every event from 1, chunks and one-off events alike, and sends each with its number', function () {
    Event::fake([liveStreamEvent('probe')::class]);
    $live = openLiveStream();

    $live->text('Hello');
    $live->send(liveStreamEvent('tool', ['name' => 'search']));
    $live->text(' world');
    $live->finish();

    $events = replayedEvents();

    expect(array_column($events, 'seq'))->toBe([1, 2, 3])
        ->and(array_column($events, 'event'))->toBe(['text', 'tool', 'text'])
        ->and(array_map(fn (array $event): int => $event['data']['seq'], $events))->toBe([1, 2, 3])
        ->and($live->lastSeq())->toBe(3);

    $sent = Event::dispatched(liveStreamEvent('probe')::class)->map(fn (array $args): ?int => $args[0]->seq);
    expect($sent->all())->toBe([1, 2, 3]);
});

it('sends pending reasoning before pending text', function () {
    $live = openLiveStream();

    $live->text('The answer');
    $live->reasoning('Thinking it over');
    $live->flush();
    $live->reasoning(' and more');
    $live->text('. Done.');
    $live->finish();

    expect(array_column(replayedEvents(), 'event'))->toBe(['reasoning', 'text', 'reasoning', 'text']);
});

it('splits a long text into events that each fit the broadcast limit, losing nothing', function (string $character) {
    $text = str_repeat($character, 9000);
    $live = openLiveStream();

    $live->text($text);
    $live->finish();

    $chunks = array_map(fn (array $event): string => $event['data']['text'], replayedEvents());

    expect($chunks)->not->toHaveCount(1)
        ->and(implode('', $chunks))->toBe($text);

    foreach ($chunks as $chunk) {
        expect(PayloadSize::of($chunk))->toBeLessThanOrEqual(PayloadSize::MAX_TEXT_BYTES);
    }
})->with(['ascii' => 'a', 'hindi' => 'न', 'emoji' => '😀', 'quote' => '"']);

it('holds chunks to a smaller size when the stream asks for one', function () {
    $live = LiveStream::open('test:small', text: fn (string $chunk): StreamEvent => liveStreamEvent('text', ['text' => $chunk]), chunkBytes: 100);

    $live->text(str_repeat('b', 1000));
    $live->finish();

    foreach (replayedEvents('test:small') as $event) {
        expect(PayloadSize::of($event['data']['text']))->toBeLessThanOrEqual(100);
    }
});

it('sends what is still buffered when finished, and marks the stream done', function () {
    $live = openLiveStream();
    $live->text('tail');

    expect(app(StreamReplay::class)->since('test:1', 0)['done'])->toBeFalse();

    $live->finish();

    $replay = app(StreamReplay::class)->since('test:1', 0);

    expect(collect($replay['events'])->pluck('data.text')->implode(''))->toBe('tail')
        ->and($replay['done'])->toBeTrue();
});

it('returns only the events after the given seq', function () {
    $live = openLiveStream();

    foreach (range(1, 5) as $step) {
        $live->send(liveStreamEvent('step', ['step' => $step]));
    }

    $replay = app(StreamReplay::class)->since('test:1', 3);

    expect(array_column($replay['events'], 'seq'))->toBe([4, 5])
        ->and(array_map(fn (array $event): int => $event['data']['step'], $replay['events']))->toBe([4, 5])
        ->and($replay['head'])->toBe(5)
        ->and($replay['done'])->toBeFalse()
        ->and($replay['truncated'])->toBeFalse();
});

it('carries on numbering when a stream is opened again', function () {
    openLiveStream()->send(liveStreamEvent('first'))->finish();

    $resumed = openLiveStream()->send(liveStreamEvent('second'));

    $replay = app(StreamReplay::class)->since('test:1', 0);

    expect(array_column($replay['events'], 'seq'))->toBe([1, 2])
        ->and($resumed->lastSeq())->toBe(2)
        ->and($replay['done'])->toBeFalse();
});

it('stops keeping events past the cap and says so', function () {
    Event::fake([liveStreamEvent('probe')::class]);
    $live = openLiveStream();

    foreach (range(1, StreamReplay::MAX_EVENTS + 5) as $step) {
        $live->send(liveStreamEvent('step', ['step' => $step]));
    }

    $replay = app(StreamReplay::class)->since('test:1', StreamReplay::MAX_EVENTS - 2);

    expect(array_column($replay['events'], 'seq'))->toBe([StreamReplay::MAX_EVENTS - 1, StreamReplay::MAX_EVENTS])
        ->and($replay['head'])->toBe(StreamReplay::MAX_EVENTS + 5)
        ->and($replay['truncated'])->toBeTrue();
});

it('reports a cache it cannot write to instead of failing the stream', function () {
    Exceptions::fake();

    $cache = Mockery::mock(Repository::class);
    $cache->shouldReceive('get', 'put', 'forget')->andThrow(new RuntimeException('cache down'));
    app()->instance(StreamReplay::class, new StreamReplay($cache));

    $live = openLiveStream();
    $live->send(liveStreamEvent('tool'));
    $live->finish();

    expect($live->lastSeq())->toBe(1);
    Exceptions::assertReported(RuntimeException::class);
});
