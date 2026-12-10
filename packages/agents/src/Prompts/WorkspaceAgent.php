<?php

namespace Agent1o1\Agents\Prompts;

use Agent1o1\Agents\Contracts\TurnAttachments;
use Agent1o1\Agents\Enums\AgentMessageRole;
use Agent1o1\Agents\GenerationSettings;
use Agent1o1\Agents\Models\AgentMessage;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Agents\Prompts\Concerns\AppliesGenerationSettings;
use Agent1o1\Agents\Runtime\ContextBudget;
use Agent1o1\Agents\Runtime\PauseState;
use Agent1o1\Agents\Runtime\TranscriptReplay;
use Agent1o1\Agents\Tools\Workspace\ReadToolResultTool;
use Illuminate\Support\Collection;
use Laravel\Ai\Attributes\CacheInstructions;
use Laravel\Ai\Attributes\CacheToolDefinitions;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\RepairToolCalls;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Promptable;

/**
 * Wraps an `AgentSession` as a `Laravel\Ai` agent: the standalone-chat path
 * from docs/AGENTS_PLAN.md's "Agent turn loop" section. `$instructions` is
 * pre-composed by `Services\Agents\SkillInjector` (base instructions +
 * attached Skills + always-included knowledge) and `$tools` by
 * `Services\Agents\ToolRegistry`: both handed in by `AgentRunner`; this
 * class has no opinion on either, only exposes what it's given.
 */
#[MaxSteps(15)]
#[CacheInstructions]
#[CacheToolDefinitions]
#[RepairToolCalls]
class WorkspaceAgent implements Agent, Conversational, HasTools
{
    use AppliesGenerationSettings, Promptable;

    /**
     * How many of the most recent messages are sent as prior context. The
     * full transcript stays in `agent_messages`; only what the provider sees
     * is bounded, so a long conversation can't grow past the context window.
     */
    public const int HISTORY_LIMIT = 50;

    /**
     * How much of each earlier tool result is replayed. Every turn resends
     * the whole history, so a fetched web page or long search result would
     * otherwise be paid for again on every later turn of the conversation.
     */
    public const MAX_REPLAYED_RESULT_CHARS = 4000;

    /**
     * `$beforeMessageId` excludes the just-persisted user turn from
     * `messages()` - `AgentRunner` writes it to `agent_messages` before
     * building this class, and the SDK appends the live `prompt()` argument
     * as the latest user message itself, so including it here would
     * duplicate it in the context sent to the provider.
     *
     * `$resumingMessageId` is set when a paused turn is being resumed with
     * approval decisions: that assistant message is replayed with its
     * unanswered calls intact (`PauseState::replay()`) instead of the usual
     * results-only replay, since those calls are what the decisions answer.
     *
     * `$historyTokens` is how many tokens the replayed history may use
     * (`ContextBudget::historyTokens()`); null replays the whole window.
     *
     * @param  array<int, Tool>  $tools
     */
    public function __construct(
        private readonly string $instructions,
        private readonly AgentSession $session,
        private readonly ?string $beforeMessageId = null,
        private readonly array $tools = [],
        private readonly ?GenerationSettings $settings = null,
        private readonly ?string $resumingMessageId = null,
        private readonly ?int $historyTokens = null,
    ) {}

    public function instructions(): string
    {
        return $this->instructions;
    }

    /**
     * @return iterable<int, Tool>
     */
    public function tools(): iterable
    {
        return $this->tools;
    }

    /**
     * The latest `HISTORY_LIMIT` user/assistant messages, oldest first.
     *
     * A user message with no reply after it belongs to a turn that failed:
     * it is kept in the transcript but left out here, so the model isn't
     * handed a question it never answered. When the limit cuts the
     * transcript, the window is also trimmed to start on a user message,
     * since the cut can land mid-exchange.
     *
     * A past user message that carried attachments is replayed with them,
     * so the model can still refer back to a file sent earlier in the
     * conversation.
     *
     * The window is then held to `$historyTokens`: see `withinBudget()`.
     *
     * @return iterable<int, Message>
     */
    public function messages(): iterable
    {
        $attachments = app(TurnAttachments::class);

        $history = $this->session->messages()
            ->whereIn('role', [AgentMessageRole::User, AgentMessageRole::Assistant])
            ->when($this->beforeMessageId !== null, fn ($query) => $query->where('id', '!=', $this->beforeMessageId))
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get()
            ->tap($attachments->preload(...))
            ->reverse()
            ->values();

        $window = TranscriptReplay::answeredWindow($history, self::HISTORY_LIMIT, fn (AgentMessage $message): bool => $message->role === AgentMessageRole::User);

        return $this->withinBudget($window)
            ->flatMap(function (AgentMessage $message) use ($attachments): array {
                $files = $message->role === AgentMessageRole::User ? $attachments->forMessage($message) : [];

                return match (true) {
                    $message->id === $this->resumingMessageId && $message->paused_state !== null => PauseState::replay($message->content, $message->tool_calls, $message->tool_results, $message->paused_state),
                    $message->role === AgentMessageRole::Assistant => TranscriptReplay::assistantTurn($message->content, $message->tool_calls, $message->tool_results, self::MAX_REPLAYED_RESULT_CHARS, ReadToolResultTool::NAME),
                    $files !== [] => [new UserMessage($message->content, $files)],
                    default => [new Message($message->role->value, $message->content)],
                };
            })
            ->values()
            ->all();
    }

    /**
     * The newest messages of `$window` that fit in `$historyTokens`, still
     * starting on a user message. The latest exchange is always kept,
     * whatever it costs: it is what the new message follows on from, and
     * when resuming it holds the paused calls the decisions answer.
     *
     * @param  Collection<int, AgentMessage>  $window
     * @return Collection<int, AgentMessage>
     */
    private function withinBudget(Collection $window): Collection
    {
        if ($this->historyTokens === null) {
            return $window;
        }

        $kept = [];
        $used = 0;

        foreach ($window->reverse()->values() as $index => $message) {
            $cost = $this->estimatedTokens($message);

            if ($index >= 2 && $used + $cost > $this->historyTokens) {
                break;
            }

            $used += $cost;
            array_unshift($kept, $message);
        }

        if (count($kept) === $window->count()) {
            return $window;
        }

        return collect($kept)
            ->skipUntil(fn (AgentMessage $message): bool => $message->role === AgentMessageRole::User)
            ->values();
    }

    /**
     * What one stored message costs once replayed: its text, its tool calls,
     * its tool results as cut short for replay, and its attachments.
     */
    private function estimatedTokens(AgentMessage $message): int
    {
        $tokens = ContextBudget::estimate((string) $message->content);

        if ($message->role === AgentMessageRole::Assistant) {
            $tokens += ContextBudget::estimate((string) json_encode($message->tool_calls ?? []));

            foreach ($message->tool_results ?? [] as $result) {
                $text = is_string($result['result'] ?? null) ? $result['result'] : (string) json_encode($result['result'] ?? null);

                // The cut-short note adds a couple of hundred characters.
                $tokens += ContextBudget::estimate(mb_substr($text, 0, self::MAX_REPLAYED_RESULT_CHARS + 300));
            }
        }

        $tokens += app(TurnAttachments::class)->tokensFor($message);

        return $tokens;
    }
}
