<?php

namespace App\Listeners\Channels;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\Enums\AgentActionStatus;
use Agent1o1\Workflows\Events\RunCancelled;
use Agent1o1\Workflows\Events\RunCompleted;
use Agent1o1\Workflows\Events\RunFailed;
use App\Contracts\Channels\ChannelConnection;
use App\Enums\Queue;
use App\Events\Agents\AgentActionsRequested;
use App\Models\Agents\AgentAction;
use App\Models\Agents\AgentSession;
use App\Models\Agents\WorkspaceAgentPolicy;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelMessage;
use App\Models\Runs\Run;
use App\Services\Agents\AgentRunner;
use App\Services\Channels\ChannelAdapters;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\ChannelLinks;
use App\Services\Channels\ChannelOutbox;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ReplyKeys;
use App\Services\Channels\ReplyStreams;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Posts an agent's turn back to the channel thread it came from: the reply
 * when it finishes (replacing the "working on it" placeholder) and the files
 * it made, where the channel takes files (`SendsFiles`), the error
 * when it fails, and what it is waiting on when it pauses: approve/reject
 * buttons (where the workspace allows deciding from chat, else a link to the
 * app) or the question it asked, with its options as buttons.
 *
 * Only turns that came from a channel are queued at all (`shouldQueue()`). Each post is idempotent (`ReplyKeys`), so a retry after
 * a rate limit never posts twice.
 */
class DeliverChannelReplies implements ShouldQueue
{
    public string $queue = Queue::ChannelsOutbound->value;

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 30, 60, 120];

    public function __construct(
        private readonly ChannelOutbox $outbox,
        private readonly ChannelAdapters $adapters,
        private readonly ChannelInbox $inbox,
        private readonly ReplyStreams $streams,
    ) {}

    /**
     * Only turns started from a channel message (marked when they start):
     * a turn someone started in the app, on a conversation that began in
     * Slack, is answered in the app only.
     */
    public function shouldQueue(RunCompleted|RunFailed|RunCancelled|AgentActionsRequested $event): bool
    {
        return $event->run->runnable_type === (new AgentSession)->getMorphClass()
            && ChannelMessage::query()->where('idempotency_key', ReplyKeys::turn($event->run->id))->exists();
    }

    /**
     * A turn closed because the person wrote again while it waited on an
     * approval posts nothing: their new message's turn is the answer now.
     */
    public function handleCompleted(RunCompleted $event): void
    {
        $conversation = $this->conversationFor(Run::of($event->run));

        if ($conversation === null) {
            return;
        }

        if ($this->wasAbandoned(Run::of($event->run))) {
            return;
        }

        $text = trim((string) ($event->run->output['text'] ?? ''));

        if (($event->run->output['stop_reason'] ?? null) === 'step_limit') {
            $text .= "\n\n_I ran out of steps before finishing. Reply \"continue\" to let me carry on._";
        }

        $this->reply(Run::of($event->run), $conversation,
            ReplyKeys::final($event->run->id),
            ChannelReply::text(trim($text) !== '' ? trim($text) : 'Done.'),
            replacing: ReplyKeys::placeholder($event->run->id),
        );

        $this->outbox->sendFiles($conversation, Run::of($event->run));

        $this->inbox->continueQueue($conversation);
    }

    public function handleFailed(RunFailed $event): void
    {
        $conversation = $this->conversationFor(Run::of($event->run));

        if ($conversation === null) {
            return;
        }

        $error = trim((string) $event->run->error);

        $this->reply(Run::of($event->run), $conversation,
            ReplyKeys::final($event->run->id),
            ChannelReply::text(($error !== '' ? "Something went wrong: {$error}" : 'Something went wrong while answering.').' Please try again.'),
            replacing: ReplyKeys::placeholder($event->run->id),
        );

        $this->inbox->continueQueue($conversation);
    }

    /**
     * Stopped with `!stop`: the placeholder says so.
     */
    public function handleCancelled(RunCancelled $event): void
    {
        $conversation = $this->conversationFor(Run::of($event->run));

        if ($conversation === null) {
            return;
        }

        $this->reply(Run::of($event->run), $conversation,
            ReplyKeys::final($event->run->id),
            ChannelReply::text(trim(trim((string) ($event->run->output['text'] ?? ''))."\n\n_Stopped._")),
            replacing: ReplyKeys::placeholder($event->run->id),
        );

        $this->inbox->continueQueue($conversation);
    }

    public function handleWaiting(AgentActionsRequested $event): void
    {
        $conversation = $this->conversationFor(Run::of($event->run));

        if ($conversation === null || $event->actions->isEmpty()) {
            return;
        }

        $soFar = trim((string) ($event->run->output['text'] ?? ''));
        $question = $event->actions->first(fn (AgentAction $action): bool => $action->tool_kind === ActionToolKind::Question);
        $approvals = $event->actions->reject(fn (AgentAction $action): bool => $action->tool_kind === ActionToolKind::Question)->values();

        $buttons = $this->adapters->for($conversation->channel)->canShowButtons();

        $reply = $question !== null
            ? $this->question($soFar, $question, $buttons)
            : $this->approvals($soFar, $approvals, $conversation, $buttons);

        $this->reply(Run::of($event->run), $conversation,
            ReplyKeys::waiting($event->run->id, $event->actions->pluck('id')->all()),
            $reply,
            replacing: ReplyKeys::placeholder($event->run->id),
        );
    }

    private function question(string $soFar, AgentAction $question, bool $buttons): ChannelReply
    {
        $asked = (string) ($question->arguments['question'] ?? 'The agent has a question.');
        $options = array_values(array_filter((array) ($question->arguments['options'] ?? []), 'is_string'));
        $hasForm = ($question->arguments['fields'] ?? []) !== [];

        return new ChannelReply(
            trim($soFar."\n\n*{$asked}*"),
            question: $hasForm ? null : ['action_id' => $question->id, 'options' => $options],
            footer: $hasForm
                ? 'This question has a form: answer it in the app: '.ChannelLinks::session($question->session)
                : match (true) {
                    ! $buttons => 'Reply to answer.',
                    $options === [] => 'Reply in this thread to answer.',
                    default => 'Pick an answer, or reply in this thread.',
                },
        );
    }

    /**
     * @param  Collection<int, AgentAction>  $approvals
     */
    private function approvals(string $soFar, Collection $approvals, ChannelConversation $conversation, bool $buttons): ChannelReply
    {
        $count = $approvals->count();
        $text = trim($soFar."\n\n".($count === 1 ? 'This needs an approval before I go ahead:' : "These {$count} actions need an approval before I go ahead:"));

        $inChat = $buttons
            && ($conversation->connection instanceof ChannelConnection && $conversation->connection->provesSenders())
            && WorkspaceAgentPolicy::forWorkspace($conversation->workspace_id)->allow_chat_approvals;

        if (! $inChat) {
            $names = $approvals->map(fn (AgentAction $action): string => "• `{$action->tool_name}`")->implode("\n");

            return ChannelReply::text("{$text}\n{$names}", footer: 'Approve or decline in the app: '.ChannelLinks::session($conversation->session));
        }

        return new ChannelReply($text, approvals: $approvals, footer: 'Only members who may approve this agent\'s actions can decide.');
    }

    /**
     * Sends the reply over the placeholder, holding the reply's lock so a
     * streamed edit of the placeholder can't land after it.
     */
    private function reply(Run $run, ChannelConversation $conversation, string $key, ChannelReply $reply, string $replacing): void
    {
        $this->streams->whileReplying($run->id, fn () => $this->outbox->send($conversation, $key, $reply, replacing: $replacing));
        $this->streams->forget($run->id);
    }

    private function wasAbandoned(Run $run): bool
    {
        return AgentAction::query()
            ->where('run_id', $run->id)
            ->where('status', AgentActionStatus::Cancelled)
            ->where('decision_note', AgentRunner::MOVED_ON_NOTE)
            ->exists();
    }

    /**
     * The reply never got through. Messages queued behind the turn are
     * still started, rather than left waiting on a reply that won't come.
     */
    public function failed(RunCompleted|RunFailed|RunCancelled|AgentActionsRequested $event, Throwable $e): void
    {
        if ($event instanceof AgentActionsRequested) {
            return;
        }

        $conversation = $this->conversationFor(Run::of($event->run));

        if ($conversation !== null) {
            $this->inbox->continueQueue($conversation);
        }
    }

    private function conversationFor(Run $run): ?ChannelConversation
    {
        return ChannelConversation::query()
            ->where('agent_session_id', $run->runnable_id)
            ->with(['session', 'connection'])
            ->first();
    }
}
