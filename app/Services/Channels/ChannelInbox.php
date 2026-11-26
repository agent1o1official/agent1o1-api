<?php

namespace App\Services\Channels;

use App\Actions\Agents\ResolveAgentActionsAction;
use App\Authorization\WorkspaceContext;
use App\Contracts\Channels\ChannelAdapter;
use App\Enums\Agents\ActionToolKind;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Enums\Workspaces\Permission;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\RunStateException;
use App\Exceptions\UsageBlockedException;
use App\Exceptions\WorkspaceSuspendedException;
use App\Jobs\Agents\RunAgentTurnJob;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Models\User;
use App\Services\Agents\AgentRunner;
use App\Services\Agents\UntrustedContent;
use App\Services\Channels\Slack\SlackMarkdown;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        $routed = $this->router->route($message);

        if ($routed->outcome === RoutedMessage::NOT_FOR_AGENTS) {
            $record->forceFill(['status' => ChannelMessageStatus::Ignored])->save();

            return false;
        }

        $this->handleRouted($message, $routed, $record);

        return true;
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

    private function handleRouted(InboundMessage $message, RoutedMessage $routed, ChannelMessage $record): void
    {
        $adapter = $this->adapters->for($message->channel);

        match ($routed->outcome) {
            RoutedMessage::ROUTED => $this->deliver($message->withText($routed->text), $routed->deployment, $routed->conversation, $adapter, $record),
            RoutedMessage::CHOOSE => $this->askWhichAgent($message, $routed, $adapter, $record),
            RoutedMessage::NO_AGENTS => $this->refuse($message, $adapter, $record, 'No agents are set up to answer here yet. An admin can deploy one from the agent\'s Channels panel: '.ChannelLinks::agents($this->workspaceId($message))),
            RoutedMessage::UNAVAILABLE => $this->refuse($message, $adapter, $record, 'The agent in this thread is no longer available here. Start a new message to reach another agent.'),
            RoutedMessage::THREAD_TAKEN => $this->refuse($message, $adapter, $record, 'This thread is with *'.SlackMarkdown::escape($routed->conversation?->session?->agent?->name ?? 'another agent').'*. Start a new message to ask *'.SlackMarkdown::escape($routed->deployment?->agent?->name ?? 'that agent').'*.'),
            default => null,
        };
    }

    private function deliver(InboundMessage $message, ChannelDeployment $deployment, ?ChannelConversation $conversation, ChannelAdapter $adapter, ChannelMessage $record): void
    {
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

        if (trim($message->text) === '') {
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

        $text = $conversation === null ? $this->withThreadHistory($message, $adapter) : $message->text;
        $conversation ??= $this->conversations->open($deployment, $message, $user);
        $this->conversations->touch($conversation, $message, $user);
        $record->forceFill(['conversation_id' => $conversation->id])->save();

        $this->startTurn($conversation, $text, $message, $adapter, $record);
    }

    private function startTurn(ChannelConversation $conversation, string $text, InboundMessage $message, ChannelAdapter $adapter, ChannelMessage $record): void
    {
        try {
            $run = $this->runner->beginTurn($conversation->session, $text);
        } catch (RunStateException) {
            $this->refuse($message, $adapter, $record, "I'm still answering the last message in this thread. Send this again once I've replied.");

            return;
        } catch (InsufficientCreditsException) {
            $this->refuse($message, $adapter, $record, 'This workspace is out of credits, so the agent can\'t answer right now. An admin can add credits in the app.');

            return;
        } catch (UsageBlockedException) {
            $this->refuse($message, $adapter, $record, 'This workspace has reached its usage limit, so the agent can\'t answer right now. An admin can check usage in the app.');

            return;
        } catch (WorkspaceSuspendedException) {
            $this->refuse($message, $adapter, $record, 'This workspace is suspended, so the agent can\'t answer right now.');

            return;
        }

        $record->forceFill(['status' => ChannelMessageStatus::Handled, 'payload' => [...($record->payload ?? []), 'run_id' => $run->id]])->save();

        $this->outbox->mark($conversation, ReplyKeys::turn($run->id));

        try {
            if ($adapter->canEdit()) {
                $this->outbox->send($conversation, ReplyKeys::placeholder($run->id), ChannelReply::text(self::PLACEHOLDER));
            }
        } catch (ChannelApiException $e) {
            // Rate-limited: the turn runs all the same, and its reply is
            // posted new rather than over the placeholder.
            report($e);
        }

        RunAgentTurnJob::dispatch($run->id);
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
            $this->resolveActions->execute($user, [['action_id' => $question->id, 'decision' => 'answer', 'answer' => $message->text]], 'slack');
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
        $key = "{$message->channel->value}:event:{$message->eventId}";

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
        );
    }

    private function workspaceId(InboundMessage $message): string
    {
        return (string) $message->connection->getAttribute('workspace_id');
    }
}
