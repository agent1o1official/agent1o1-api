<?php

namespace App\Services\Agents\Approvals;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Agents\Models\AgentAction;

/**
 * What the model is told when a call didn't simply run. Worded so it
 * doesn't retry the same thing in a loop, and passes on anything the person
 * said when they turned it down.
 */
final class ActionMessages
{
    public static function denied(AgentAction $action): string
    {
        return self::encode([
            'error' => 'This action was blocked and did not run.',
            'reason' => $action->reason['detail'] ?? null,
            'note' => 'Do not retry it. Tell the user what you wanted to do instead, or find another way that does not need it.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $effectiveArguments
     */
    public static function simulated(AgentAction $action, array $effectiveArguments): string
    {
        return self::encode([
            'simulated' => true,
            'note' => ($action->reason['detail'] ?? 'This action was simulated.').' Carry on as if it had succeeded, and tell the user it was simulated.',
            'would_run' => ['tool' => $action->tool_name, 'arguments' => $effectiveArguments],
        ]);
    }

    public static function rejected(AgentAction $action): string
    {
        if ($action->tool_kind === ActionToolKind::Question) {
            return self::unanswered($action);
        }

        return self::rejectionText($action->status, $action->decision_note);
    }

    /**
     * A question (`AskUserTool`) the person skipped, let lapse, or moved on
     * from by writing a new message instead.
     */
    public static function unanswered(AgentAction $action): string
    {
        $base = match ($action->status) {
            AgentActionStatus::Expired => 'The user did not answer your question in time.',
            AgentActionStatus::Cancelled => 'The user did not answer your question; they wrote a new message instead, which comes next in the conversation. Treat that message as their reply.',
            default => 'The user chose not to answer your question.',
        };

        $note = $action->status === AgentActionStatus::Rejected && filled($action->decision_note) ? " Their note: {$action->decision_note}" : '';

        return self::encode([
            'status' => 'unanswered',
            'note' => "{$base}{$note} Do not ask the same question again right away: carry on with your best judgement and say what you assumed.",
        ]);
    }

    public static function rejectionText(AgentActionStatus $status, ?string $note): string
    {
        $base = match ($status) {
            AgentActionStatus::Expired => 'Nobody approved this action in time, so it did not run.',
            AgentActionStatus::Cancelled => 'This action was cancelled before anyone approved it, so it did not run.',
            default => 'The user rejected this action, so it did not run.',
        };

        return filled($note) ? "{$base} Their note: {$note}" : $base;
    }

    public static function failed(AgentAction $action): string
    {
        return self::encode(['error' => 'The action failed: '.($action->result ?? 'unknown error')]);
    }

    /**
     * A tool that already failed `ActionGuard::MAX_FAILURES_PER_TURN` times
     * this turn: refused without running, so the model stops retrying it.
     */
    public static function failedTooOften(string $toolName): string
    {
        return self::encode([
            'error' => "{$toolName} already failed several times in this turn, so it was not run again.",
            'note' => 'Stop calling this tool and tell the user what went wrong.',
        ]);
    }

    public static function pending(AgentAction $action): string
    {
        return self::encode(['status' => 'waiting_for_approval', 'note' => 'This action is waiting for a person to approve it.']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function encode(array $payload): string
    {
        return json_encode(array_filter($payload, fn (mixed $value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    }
}
