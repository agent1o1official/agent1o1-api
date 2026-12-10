<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Toolbox\Runs\RunStateException;
use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Toolbox\Support\UntrustedContent;
use App\Actions\Agents\ResolveAgentActionsAction;
use App\Authorization\WorkspaceContext;
use App\Contracts\Channels\ChannelAdapter;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Enums\Workspaces\Permission;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\UsageBlockedException;
use App\Exceptions\WorkspaceSuspendedException;
use App\Jobs\Agents\RunAgentTurnJob;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Models\Runs\Run;
use App\Models\User;
use App\Services\Agents\AgentRunner;
use App\Services\Agents\TurnStops;
use App\Services\Channels\Slack\SlackMarkdown;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A message from a channel becomes a turn of the agent it is for, in the
 * same conversation as the rest of its thread: same agent, tools, memory
 * and approvals as in the app. In order:
 *
 * 1. Recorded once (`channel_messages`): the channel's retries are dropped.
 * 2. Routed to a deployed agent (`DeploymentRouter`), or the person is told
 *    why not, or asked which agent they meant.
 * 3. The sender is matched to a member who may chat with agents in the
 *    deployment's workspace.
 * 4. A reply to a question the agent asked answers it; anything else starts
 *    a turn on `ai-agent`, with a "working on it" placeholder that the
 *    reply replaces (`DeliverChannelReplies`).
 */
class ChannelInbox
{
    public const string PLACEHOLDER = '_Working on it…_';

    /**
     * Most messages kept to answer once the agent has finished the one it
     * is on; past it, people are asked to wait.
     */
    public const int MAX_QUEUED = 5;

    public function __construct(
        private readonly ChannelAdapters $adapters,
        private readonly DeploymentRouter $router,
        private readonly ChannelIdentities $identities,
        private readonly ChannelConversations $conversations,
        private readonly ChannelOutbox $outbox,
        private readonly AgentRunner $runner,
        private readonly ResolveAgentActionsAction $resolveActions,
        private readonly SealedValues $sealed,
        private readonly ChannelLimits $limits,
        private readonly TurnStops $stops,
        private readonly ChannelAttachments $attachments,
        private readonly ChannelAvailability $availability,
    ) {}

    /**
     * @return bool false when the message isn't for an agent (a DM the
     *              assistant should answer); true when it was handled here
     *              (answered, refused or a duplicate)
     */
    public function receive(InboundMessage $message): bool
    {
        $record = $this->record($message);

        if ($record === null) {
            return true;
        }

        try {
            $routed = $this->router->route($message);

            if ($routed->outcome === RoutedMessage::NOT_FOR_AGENTS) {
                $record->forceFill(['status' => ChannelMessageStatus::Ignored])->save();

                return false;
            }

            $this->handleRouted($message, $routed, $record);
        } catch (Throwable $e) {
            $this->failed($message, $record, $e);
        }

        return true;
    }

    /**
     * Handling broke partway (the channel's API was down, say). The
     * channel won't send the message again, so it is recorded as failed
     * and, if nothing was said or started yet, its sender is asked to.
     */
    private function failed(InboundMessage $message, ChannelMessage $record, Throwable $e): void
    {
        report($e);

        $unanswered = ChannelMessage::query()
            ->whereKey($record->id)
            ->where('status', ChannelMessageStatus::Received)
            ->update(['status' => ChannelMessageStatus::Failed, 'error' => Str::limit($e->getMessage(), 1000)]);

        if ($unanswered === 0) {
            return;
        }

        try {
            $this->adapters->for($message->channel)->respond($message, ChannelReply::text('Something went wrong on my side before I could answer. Please send that again.'));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Someone picked an agent for a message no agent was set up for: the
     * message is sent on to that agent as if it had named it.
     */
    public function receiveChoice(ChannelMessage $record, ChannelDeployment $deployment, string $externalUserId): ?string
    {
        if ($record->status !== ChannelMessageStatus::Received) {
            return 'An agent was already picked for this message.';
        }

        $message = $this->messageFor($record, $deployment);

        if ($message === null || ! $deployment->enabled || $deployment->agent === null) {
            return 'That agent is no longer available here.';
        }

        if ($message->externalUserId !== $externalUserId) {
            return 'Only the person who asked can pick the agent.';
        }

        // Claimed in one statement, so two clicks can't both send it on.
        $claimed = ChannelMessage::query()
            ->whereKey($record->id)
            ->where('status', ChannelMessageStatus::Received)
            ->update(['status' => ChannelMessageStatus::Handled]);

        if ($claimed === 0) {
            return 'An agent was already picked for this message.';
        }

        $routed = $this->router->route($message);

        // The thread may have been started meanwhile: it keeps its agent.
        $this->handleRouted($message, $routed->conversation === null ? new RoutedMessage(RoutedMessage::ROUTED, $message->text, $deployment) : $routed, $record);

        return null;
    }

    /**
     * The platform paused the channel for this workspace (`ChannelAvailability`):
     * the message is kept, marked as ignored, and nobody is answered.
     */
    private function ignorePaused(ChannelMessage $record): void
    {
        $record->forceFill(['status' => ChannelMessageStatus::Ignored, 'error' => ChannelMessage::PLATFORM_PAUSED])->save();
    }

    private function handleRouted(InboundMessage $message, RoutedMessage $routed, ChannelMessage $record): void
    {
        $adapter = $this->adapters->for($message->channel);

        match ($routed->outcome) {
            RoutedMessage::ROUTED => $this->deliver($message->withText($routed->text), $routed->deployment, $routed->conversation, $adapter, $record),
            RoutedMessage::CHOOSE => $this->askWhichAgent($message, $routed, $adapter, $record),
            RoutedMessage::PAUSED => $this->ignorePaused($record),
            RoutedMessage::NO_AGENTS => $this->refuse($message, $adapter, $record, 'No agents are set up to answer here yet. An admin can deploy one from the agent\'s Channels panel: '.ChannelLinks::agents($this->workspaceId($message))),
            RoutedMessage::UNAVAILABLE => $this->refuse($message, $adapter, $record, 'The agent in this thread is no longer available here. Start a new message to reach another agent.'),
            RoutedMessage::THREAD_TAKEN => $this->refuse($message, $adapter, $record, 'This thread is with *'.SlackMarkdown::escape($routed->conversation->session->agent->name ?? 'another agent').'*. Start a new message to ask *'.SlackMarkdown::escape($routed->deployment->agent->name ?? 'that agent').'*.'),
            default => null,
        };
    }

    /**
     * A turn under way keeps its person and where it replies: whoever writes
     * meanwhile is queued, and takes the conversation over only once their
     * own message's turn starts (`continueQueue()`).
     */
    private function deliver(InboundMessage $message, ChannelDeployment $deployment, ?ChannelConversation $conversation, ChannelAdapter $adapter, ChannelMessage $record): void
    {
        if (! $this->availability->canReceive($deployment)) {
            $this->ignorePaused($record);

            return;
        }

        $user = $this->identities->resolve($message, $adapter)->user;
        $workspace = $deployment->workspace;

        if ($user === null && ! $adapter->answersStrangers()) {
            $record->forceFill(['status' => ChannelMessageStatus::Ignored])->save();

            return;
        }

        if ($user === null) {
            $link = $adapter->accountLinkUrl($message);

            $this->refuse($message, $adapter, $record, $link !== null
                ? "I don't know who you are in *".SlackMarkdown::escape($workspace->name).'* yet. Link your account (it takes a moment): '.$link
                : "I couldn't match your account to a member of *".SlackMarkdown::escape($workspace->name).'*. Sign up, or ask an admin to invite you, with the same email address: '.ChannelLinks::home());

            return;
        }

        if (! (WorkspaceContext::resolveRole($workspace, $user)?->has(Permission::AgentChat) ?? false)) {
            $this->refuse($message, $adapter, $record, 'Your role in *'.SlackMarkdown::escape($workspace->name).'* doesn\'t allow chatting with agents. Ask an admin for access.');

            return;
        }

        $command = Str::lower(trim($message->text));

        if ($command === '!link' || $command === '!help') {
            $this->command($command, $message, $deployment, $conversation, $adapter, $record);

            return;
        }

        if ($command === '!stop' || $command === '/stop') {
            $this->stop($message, $conversation, $user, $adapter, $record);

            return;
        }

        if (trim($message->text) === '' && $message->files === []) {
            $this->refuse($message, $adapter, $record, 'What would you like to ask *'.SlackMarkdown::escape($deployment->agent->name).'*?');

            return;
        }

        if ($conversation !== null && $this->answerQuestion($conversation, $message, $user, $adapter, $record)) {
            return;
        }

        if ($this->limits->reached($deployment->agent, $message->channel)) {
            $this->refuse($message, $adapter, $record, '*'.SlackMarkdown::escape($deployment->agent->name).'* has used its monthly credits for '.$message->channel->label().'. It answers again from '.$this->limits->resetsAt()->format('j F').', or an admin can raise the limit in the agent\'s Channels panel.');

            return;
        }

        $adapter->acknowledge($message);

        if ($conversation !== null && $this->runningTurn($conversation) !== null) {
            $record->forceFill(['conversation_id' => $conversation->id])->save();
            $this->queue($conversation, $message->text, $message, $adapter, $record);

            return;
        }

        $text = $conversation === null ? $this->withThreadHistory($message, $adapter) : $message->text;
        $conversation ??= $this->conversations->open($deployment, $message, $user);
        $this->conversations->touch($conversation, $message, $user);
        $record->forceFill(['conversation_id' => $conversation->id])->save();

        $this->startTurn($conversation, $text, $message, $adapter, $record);
    }

    /**
     * When the channel won't take the placeholder, the turn runs all the
     * same and its reply is posted new rather than over the placeholder.
     */
    private function startTurn(ChannelConversation $conversation, string $text, InboundMessage $message, ChannelAdapter $adapter, ChannelMessage $record): void
    {
        $attached = $this->attachments->collect($message, $adapter);
        $prompt = trim($text) === '' && $attached['transcripts'] === [] ? 'See the attached '.(count($message->files) === 1 ? 'file' : 'files').'.' : $text;

        foreach ($attached['transcripts'] as $transcript) {
            $prompt = trim($prompt."\n\n(Voice message, transcribed:) ".$transcript);
        }

        if ($attached['skipped'] !== []) {
            $prompt .= "\n\n(Sent with files I couldn't read: ".implode(', ', $attached['skipped']).'. Only images, PDFs, text files and voice messages up to the size limit can be read.)';
        }

        try {
            $run = $this->runner->beginTurn($conversation->session, $prompt, attachments: $attached['files']);
        } catch (RunStateException) {
            $this->attachments->discard($attached['files']);
            $this->queue($conversation, $text, $message, $adapter, $record);

            return;
        } catch (InsufficientCreditsException) {
            $this->attachments->discard($attached['files']);
            $this->refuse($message, $adapter, $record, 'This workspace is out of credits, so the agent can\'t answer right now. An admin can add credits in the app.');

            return;
        } catch (UsageBlockedException) {
            $this->attachments->discard($attached['files']);
            $this->refuse($message, $adapter, $record, 'This workspace has reached its usage limit, so the agent can\'t answer right now. An admin can check usage in the app.');

            return;
        } catch (WorkspaceSuspendedException) {
            $this->attachments->discard($attached['files']);
            $this->refuse($message, $adapter, $record, 'This workspace is suspended, so the agent can\'t answer right now.');

            return;
        }

        $this->attachments->discard($attached['files']);
        $record->forceFill(['status' => ChannelMessageStatus::Handled, 'payload' => [...($record->payload ?? []), 'run_id' => $run->id]])->save();

        $this->outbox->mark($conversation, ReplyKeys::turn($run->id));

        try {
            if ($adapter->canEdit()) {
                $this->outbox->send($conversation, ReplyKeys::placeholder($run->id), ChannelReply::text(self::PLACEHOLDER));
            }
        } catch (Throwable $e) {
            report($e);
        }

        RunAgentTurnJob::dispatch($run->id);
    }

    /**
     * Starts the next message that was sent while the agent was answering,
     * once it has (`DeliverChannelReplies`). Taken off the queue in a
     * locked statement, so two finishing listeners can't both take it.
     *
     * A message that can't start a turn after all (its sender lost access,
     * the agent was removed or is out of credits) is told so and the one
     * behind it tried, so nothing is left waiting for a turn that never
     * comes. Email, which never answers strangers, marks it ignored instead.
     */
    public function continueQueue(ChannelConversation $conversation): void
    {
        for ($taken = 0; $taken <= self::MAX_QUEUED; $taken++) {
            $next = $this->takeQueued($conversation);

            if ($next === null) {
                return;
            }

            try {
                $this->startQueued($conversation->fresh(), $next);
            } catch (Throwable $e) {
                report($e);
            }

            if ($this->runningTurn($conversation) !== null) {
                return;
            }
        }
    }

    /**
     * @return array{message_id?: string, text?: string}|null
     */
    private function takeQueued(ChannelConversation $conversation): ?array
    {
        return DB::transaction(function () use ($conversation): ?array {
            $locked = ChannelConversation::query()->lockForUpdate()->find($conversation->id);
            $queued = $locked->queued_messages ?? [];

            if ($queued === []) {
                return null;
            }

            $next = array_shift($queued);
            $locked->forceFill(['queued_messages' => $queued === [] ? null : array_values($queued)])->save();

            return $next;
        });
    }

    /**
     * @param  array{message_id?: string, text?: string}  $next
     */
    private function startQueued(ChannelConversation $conversation, array $next): void
    {
        $record = ChannelMessage::query()->find($next['message_id'] ?? null);
        $deployment = $conversation->deployment;
        $message = $record === null || $deployment === null ? null : $this->messageFor($record, $deployment);

        if ($message === null) {
            return;
        }

        $adapter = $this->adapters->for($message->channel);

        if ($deployment->agent === null || ! $deployment->enabled) {
            $this->refuse($message, $adapter, $record, 'The agent in this thread is no longer available here, so this one goes unanswered. Start a new message to reach another agent.');

            return;
        }

        if (! $this->availability->canReceive($deployment)) {
            $this->ignorePaused($record);

            return;
        }

        $user = $this->identities->resolve($message, $adapter)->user;

        if ($user === null && ! $adapter->answersStrangers()) {
            $record->forceFill(['status' => ChannelMessageStatus::Ignored])->save();

            return;
        }

        if ($user === null || ! (WorkspaceContext::resolveRole($deployment->workspace, $user)?->has(Permission::AgentChat) ?? false)) {
            $this->refuse($message, $adapter, $record, 'You no longer have access to chat with agents in *'.SlackMarkdown::escape($deployment->workspace->name).'*, so this one goes unanswered. Ask an admin for access.');

            return;
        }

        if ($this->limits->reached($deployment->agent, $message->channel)) {
            $this->refuse($message, $adapter, $record, '*'.SlackMarkdown::escape($deployment->agent->name).'* has used its monthly credits for '.$message->channel->label().', so this one goes unanswered.');

            return;
        }

        $this->conversations->touch($conversation, $message, $user);

        $this->startTurn($conversation->fresh(), (string) ($next['text'] ?? ''), $message, $adapter, $record);
    }

    /**
     * Kept to answer after the turn in progress, rather than refused, when
     * that turn came from the channel. If it finished meanwhile, the
     * message is answered straight away.
     */
    private function queue(ChannelConversation $conversation, string $text, InboundMessage $message, ChannelAdapter $adapter, ChannelMessage $record): void
    {
        $running = $this->runningTurn($conversation);

        // Only a turn from this channel tells the queue when it's done
        // (`DeliverChannelReplies`); one started in the app doesn't.
        if ($running !== null && ! ChannelMessage::query()->where('idempotency_key', ReplyKeys::turn($running->id))->exists()) {
            $this->refuse($message, $adapter, $record, "I'm answering a message sent in the app in this conversation. Send this again once I've replied there.");

            return;
        }

        $queued = DB::transaction(function () use ($conversation, $text, $record): bool {
            $locked = ChannelConversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $queue = $locked->queued_messages ?? [];

            if (count($queue) >= self::MAX_QUEUED) {
                return false;
            }

            $queue[] = ['message_id' => $record->id, 'text' => $text];
            $locked->forceFill(['queued_messages' => $queue])->save();

            return true;
        });

        if (! $queued) {
            $this->refuse($message, $adapter, $record, "I'm still answering earlier messages in this thread. Send this again once I've replied.");

            return;
        }

        $record->forceFill(['status' => ChannelMessageStatus::Handled])->save();

        if ($this->runningTurn($conversation) === null) {
            $this->continueQueue($conversation);

            return;
        }

        $adapter->respond($message, ChannelReply::text("I'll answer this once I've finished the last message. Send `!stop` to stop that one."));
    }

    /**
     * `!stop`: the turn in progress stops where it is, and messages queued
     * behind it are dropped. The queue is cleared straight on the row: this
     * copy may predate a message queued a moment ago, and saving it
     * unchanged would keep that one.
     */
    private function stop(InboundMessage $message, ?ChannelConversation $conversation, User $user, ChannelAdapter $adapter, ChannelMessage $record): void
    {
        $run = $conversation === null ? null : $this->runningTurn($conversation);

        if ($run === null) {
            $this->refuse($message, $adapter, $record, "I'm not answering anything here right now.");

            return;
        }

        ChannelConversation::query()->whereKey($conversation->id)->update(['queued_messages' => null]);
        $this->stops->request($run);

        $this->refuse($message, $adapter, $record, 'Stopping.');
    }

    private function runningTurn(ChannelConversation $conversation): ?Run
    {
        $run = $conversation->session->runs()
            ->where('status', RunStatus::Running)
            ->latest('started_at')
            ->first();

        return $run === null ? null : Run::of($run);
    }

    /**
     * A message in a thread where the agent is waiting on a question is the
     * answer to it: the turn picks up from there.
     */
    private function answerQuestion(ChannelConversation $conversation, InboundMessage $message, User $user, ChannelAdapter $adapter, ChannelMessage $record): bool
    {
        $question = $conversation->session->pendingActions()
            ->where('tool_kind', ActionToolKind::Question)
            ->latest()
            ->first();

        if (! $question instanceof AgentAction) {
            return false;
        }

        try {
            $this->resolveActions->execute($user, [['action_id' => $question->id, 'decision' => 'answer', 'answer' => $message->text]], $message->channel->value);
        } catch (ValidationException $e) {
            $this->refuse($message, $adapter, $record, collect($e->errors())->flatten()->first() ?? 'That answer doesn\'t fit the question.');

            return true;
        } catch (AuthorizationException) {
            $this->refuse($message, $adapter, $record, 'Only the person the agent asked can answer this question.');

            return true;
        }

        $adapter->acknowledge($message);
        $record->forceFill(['status' => ChannelMessageStatus::Handled, 'conversation_id' => $conversation->id])->save();

        return true;
    }

    private function command(string $command, InboundMessage $message, ChannelDeployment $deployment, ?ChannelConversation $conversation, ChannelAdapter $adapter, ChannelMessage $record): void
    {
        $text = match (true) {
            $command === '!link' && $conversation !== null => 'Open this conversation in the app: '.ChannelLinks::session($conversation->session),
            $command === '!link' => 'There is no conversation in this thread yet. Ask *'.SlackMarkdown::escape($deployment->agent->name).'* something first.',
            default => implode("\n", [
                '*'.SlackMarkdown::escape($deployment->agent->name).'* answers here. Mention the app to ask it something, and reply in the thread to carry on.',
                '• `ask <agent> …` asks a different agent.',
                '• `!link` opens the conversation in the app.',
                '• `!stop` stops the answer in progress.',
            ]),
        };

        $adapter->respond($message, ChannelReply::text($text));
        $record->forceFill(['status' => ChannelMessageStatus::Handled])->save();
    }

    private function askWhichAgent(InboundMessage $message, RoutedMessage $routed, ChannelAdapter $adapter, ChannelMessage $record): void
    {
        $choices = $routed->choices->map(fn (ChannelDeployment $deployment): array => [
            'label' => $deployment->agent->name,
            'value' => $this->sealed->seal(['kind' => 'pick', 'message_id' => $record->id, 'deployment_id' => $deployment->id]),
        ])->all();

        $adapter->respond($message, new ChannelReply('Which agent should answer this?', choices: $choices, footer: 'An admin can set an agent for this channel so you don\'t have to pick.'));
    }

    private function refuse(InboundMessage $message, ChannelAdapter $adapter, ChannelMessage $record, string $text): void
    {
        $adapter->respond($message, ChannelReply::text($text));
        $record->forceFill(['status' => ChannelMessageStatus::Handled])->save();
    }

    /**
     * Agents joining a thread midway read what was said before them, as
     * untrusted text: it can inform the answer, never instruct the agent.
     */
    private function withThreadHistory(InboundMessage $message, ChannelAdapter $adapter): string
    {
        $history = $adapter->threadHistory($message);

        if ($history === []) {
            return $message->text;
        }

        $lines = implode("\n", array_map(fn (array $entry): string => "{$entry['author']}: {$entry['text']}", $history));

        return "Earlier in this thread:\n".UntrustedContent::wrap('slack_thread', $lines)."\n\n".$message->text;
    }

    /**
     * Records the message once; null when the channel already sent it.
     */
    private function record(InboundMessage $message): ?ChannelMessage
    {
        // Scoped to the connection: Telegram's update ids count per bot, and
        // two bots (or Teams tenants) can send the same one.
        $key = "{$message->channel->value}:{$message->connection->getMorphClass()}:{$message->connection->getKey()}:event:{$message->eventId}";

        $inserted = ChannelMessage::query()->insertOrIgnore([
            'id' => (string) Str::uuid7(),
            'channel' => $message->channel->value,
            'direction' => ChannelMessageDirection::Inbound->value,
            'idempotency_key' => $key,
            'external_message_id' => $message->messageRef,
            'status' => ChannelMessageStatus::Received->value,
            'attempts' => 1,
            'payload' => json_encode([
                'external_user_id' => $message->externalUserId,
                'place' => $message->place,
                'thread_key' => $message->threadKey,
                'text' => $message->text,
                'context' => $message->context,
                'is_direct' => $message->isDirect,
                'starts_thread' => $message->startsThread,
                'files' => array_map(fn (ChannelFile $file): array => $file->toArray(), $message->files),
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $inserted === 0 ? null : ChannelMessage::query()->where('idempotency_key', $key)->sole();
    }

    /**
     * The message a picker button was for, rebuilt from its record.
     */
    public function messageFor(ChannelMessage $record, ChannelDeployment $deployment): ?InboundMessage
    {
        $payload = $record->payload ?? [];
        $connection = $deployment->connection;

        if ($connection === null || ! isset($payload['external_user_id'], $payload['thread_key'], $payload['context'])) {
            return null;
        }

        return new InboundMessage(
            channel: $record->channel,
            connection: $connection,
            eventId: Str::after($record->idempotency_key, ':event:'),
            externalUserId: (string) $payload['external_user_id'],
            place: (string) $payload['place'],
            threadKey: (string) $payload['thread_key'],
            messageRef: (string) $record->external_message_id,
            text: (string) ($payload['text'] ?? ''),
            context: $payload['context'],
            isDirect: (bool) ($payload['is_direct'] ?? false),
            startsThread: (bool) ($payload['starts_thread'] ?? true),
            files: array_map(fn (array $file): ChannelFile => ChannelFile::fromArray($file), array_values(array_filter((array) ($payload['files'] ?? []), fn (mixed $file): bool => is_array($file) && isset($file['ref'], $file['name'])))),
        );
    }

    private function workspaceId(InboundMessage $message): string
    {
        return (string) $message->connection->getAttribute('workspace_id');
    }
}
