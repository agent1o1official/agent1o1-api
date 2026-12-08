<?php

namespace App\Events\Workflows;

use App\Broadcasting\Channels;
use App\Broadcasting\PayloadSize;
use App\Broadcasting\StreamEvent;
use App\Models\Workflows\Builder\WorkflowBuilderSession;
use Illuminate\Broadcasting\PrivateChannel;

/**
 * One step of a builder turn, pushed live to the session's channel while
 * `ProcessWorkflowBuilderMessageJob` runs. Broadcast immediately (not
 * queued): a text delta that arrives after the reply finished is useless.
 *
 * Event names on the wire (`builder.<type>`):
 * - `builder.status`: the assistant message moved to processing/completed/failed.
 * - `builder.delta`: a chunk of assistant text; concatenate in order.
 * - `builder.tool-call`: the assistant called a tool.
 * - `builder.tool-result`: that tool returned (output trimmed).
 * - `builder.draft`: the draft changed; carries the new lock version and
 *                            label, never the graph itself: refetch the session.
 *
 * Reverb and Pusher drop any event over 10 KB, so every value in the payload
 * is held to `STRING_LIMIT` bytes as sent (JSON-encoded, where one Hindi
 * character takes six); the persisted message and draft are the source of
 * truth.
 */
class WorkflowBuilderActivity extends StreamEvent
{
    /**
     * Most bytes one payload value takes JSON-encoded.
     */
    public const int STRING_LIMIT = 2000;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly WorkflowBuilderSession $session,
        public readonly string $messageId,
        public readonly string $type,
        public readonly array $payload = [],
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    protected function channels(): array
    {
        return [new PrivateChannel(Channels::workflowBuilderSession($this->session))];
    }

    public function broadcastAs(): string
    {
        return "builder.{$this->type}";
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'session_id' => $this->session->id,
            'message_id' => $this->messageId,
            ...$this->capped($this->payload),
        ];
    }

    /**
     * Each string held to `STRING_LIMIT` bytes; an array that encodes past
     * it becomes its JSON, cut the same way.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function capped(array $values): array
    {
        return array_map(function (mixed $value): mixed {
            if (is_array($value)) {
                $encoded = json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE);

                return $encoded !== false && PayloadSize::of($encoded) > self::STRING_LIMIT
                    ? PayloadSize::limit($encoded, self::STRING_LIMIT)
                    : $value;
            }

            return is_string($value) ? PayloadSize::limit($value, self::STRING_LIMIT) : $value;
        }, $values);
    }
}
