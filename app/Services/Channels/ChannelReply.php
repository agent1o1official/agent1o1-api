<?php

namespace App\Services\Channels;

use App\Models\Agents\AgentAction;
use Illuminate\Support\Collection;

/**
 * What to say on a channel, before the channel's adapter renders it: the
 * text (Markdown), optionally waiting actions to show with approve/reject
 * buttons, a question's answer options, or agents to pick from.
 *
 * A reply the outbox sends carries its `SentParts`, so an adapter that
 * splits it into several messages sends each only once.
 */
final readonly class ChannelReply
{
    /**
     * @param  Collection<int, AgentAction>|null  $approvals
     * @param  array{action_id: string, options: list<string>}|null  $question
     * @param  list<array{label: string, value: string}>  $choices  buttons whose value is sealed by the caller
     */
    public function __construct(
        public string $text,
        public ?Collection $approvals = null,
        public ?array $question = null,
        public array $choices = [],
        public ?string $footer = null,
        public ?SentParts $parts = null,
    ) {}

    public function tracking(SentParts $parts): self
    {
        return new self($this->text, $this->approvals, $this->question, $this->choices, $this->footer, $parts);
    }

    public function sentParts(): SentParts
    {
        return $this->parts ?? new SentParts;
    }

    public static function text(string $text, ?string $footer = null): self
    {
        return new self($text, footer: $footer);
    }
}
