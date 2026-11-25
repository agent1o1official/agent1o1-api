<?php

namespace App\Services\Channels;

use App\Models\Agents\AgentAction;
use Illuminate\Support\Collection;

/**
 * What to say on a channel, before the channel's adapter renders it: the
 * text (Markdown), optionally waiting actions to show with approve/reject
 * buttons, a question's answer options, or agents to pick from.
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
    ) {}

    public static function text(string $text, ?string $footer = null): self
    {
        return new self($text, footer: $footer);
    }
}
