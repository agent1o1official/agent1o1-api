<?php

namespace App\Broadcasting;

use Closure;
use LogicException;

/**
 * One streamed turn or message, as its subscribers see it: the text and
 * reasoning the model writes, batched into a few events instead of one per
 * token, interleaved with one-off events (tool activity, a status change).
 *
 * - Text and reasoning are buffered apart and sent when either reaches
 *   `FLUSH_CHARS` or `FLUSH_SECONDS` have passed since the last send.
 *   Pending reasoning always goes out before pending text, and any one-off
 *   event first sends what is pending, so order on the wire is the order
 *   things happened.
 * - Buffered text goes out in chunks that fit (`PayloadSize::chunks`).
 * - Every event sent is numbered (`seq`, from 1, strictly increasing) and
 *   kept in `StreamReplay`, so a subscriber that sees a gap or reconnects
 *   can fetch what it missed. `finish()` marks the stream done.
 *
 * Events are `StreamEvent`s, which never throw a broadcast failure into the
 * caller: a stream that cannot be delivered costs the live view only.
 */
final class LiveStream
{
    /**
     * Buffered text or reasoning is sent once it is this long...
     */
    public const int FLUSH_CHARS = 120;

    /**
     * ...or once this long has passed since the last send.
     */
    public const float FLUSH_SECONDS = 0.25;

    private string $pendingText = '';

    private string $pendingReasoning = '';

    private float $lastFlushAt;

    /**
     * @param  (Closure(string): StreamEvent)|null  $makeText
     * @param  (Closure(string): StreamEvent)|null  $makeReasoning
     */
    private function __construct(
        public readonly string $id,
        private readonly StreamReplay $replay,
        private int $seq,
        private readonly ?Closure $makeText,
        private readonly ?Closure $makeReasoning,
        private readonly int $chunkBytes,
    ) {
        $this->lastFlushAt = microtime(true);
    }

    /**
     * Opens the stream `$streamId` (e.g. `agent-turn:{runId}`). `$text` and
     * `$reasoning` build the event that carries one chunk of each; a stream
     * resumed under the same id carries on its numbering.
     *
     * @param  (Closure(string): StreamEvent)|null  $text
     * @param  (Closure(string): StreamEvent)|null  $reasoning
     * @param  int  $chunkBytes  Most JSON-encoded bytes of text one event carries.
     */
    public static function open(
        string $streamId,
        ?Closure $text = null,
        ?Closure $reasoning = null,
        int $chunkBytes = PayloadSize::MAX_TEXT_BYTES,
    ): self {
        $replay = app(StreamReplay::class);

        return new self($streamId, $replay, $replay->resume($streamId), $text, $reasoning, $chunkBytes);
    }

    /**
     * Adds reply text, sending what is buffered when it is due. Reasoning
     * still pending is sent first: it came before this text.
     */
    public function text(string $delta): self
    {
        if ($this->makeText === null) {
            throw new LogicException("Stream [{$this->id}] was opened without a text event.");
        }

        if ($this->pendingReasoning !== '') {
            $this->flush();
        }

        $this->pendingText .= $delta;

        return $this->flushIfDue($this->pendingText);
    }

    /**
     * Adds the model's reasoning, sending what is buffered when it is due.
     */
    public function reasoning(string $delta): self
    {
        if ($this->makeReasoning === null) {
            throw new LogicException("Stream [{$this->id}] was opened without a reasoning event.");
        }

        $this->pendingReasoning .= $delta;

        return $this->flushIfDue($this->pendingReasoning);
    }

    /**
     * Sends a one-off event, after whatever text and reasoning are pending.
     */
    public function send(StreamEvent $event): self
    {
        $this->flush();
        $this->emit($event);

        return $this;
    }

    /**
     * Sends whatever is buffered now: reasoning first, then text.
     */
    public function flush(): self
    {
        $reasoning = $this->pendingReasoning;
        $text = $this->pendingText;

        $this->pendingReasoning = '';
        $this->pendingText = '';
        $this->lastFlushAt = microtime(true);

        foreach (PayloadSize::chunks($reasoning, $this->chunkBytes) as $chunk) {
            $this->emit(($this->makeReasoning)($chunk));
        }

        foreach (PayloadSize::chunks($text, $this->chunkBytes) as $chunk) {
            $this->emit(($this->makeText)($chunk));
        }

        return $this;
    }

    /**
     * Sends what is buffered and marks the stream done.
     */
    public function finish(): void
    {
        $this->flush();
        $this->replay->finish($this->id);
    }

    /**
     * The `seq` of the last event sent, 0 before the first.
     */
    public function lastSeq(): int
    {
        return $this->seq;
    }

    private function flushIfDue(string $buffer): self
    {
        if (mb_strlen($buffer) >= self::FLUSH_CHARS || microtime(true) - $this->lastFlushAt >= self::FLUSH_SECONDS) {
            $this->flush();
        }

        return $this;
    }

    /**
     * Numbers `$event`, keeps it, then sends it: kept first, so a subscriber
     * that sees it and asks for what came before finds it there.
     */
    private function emit(StreamEvent $event): void
    {
        $event->sequenced(++$this->seq);
        $this->replay->record($this->id, $event);

        event($event);
    }
}
