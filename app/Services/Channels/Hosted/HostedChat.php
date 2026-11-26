<?php

namespace App\Services\Channels\Hosted;

use App\Actions\Agents\CreateAgentSessionAction;
use App\Enums\Agents\AgentMessageRole;
use App\Enums\Agents\AutonomyMode;
use App\Enums\Channels\Channel;
use App\Enums\RunStatus;
use App\Exceptions\RunStateException;
use App\Jobs\Agents\RunAgentTurnJob;
use App\Models\Agents\AgentMessage;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Runs\Run;
use App\Services\Agents\AgentRunner;
use App\Services\Agents\KnowledgeCitations;
use App\Services\Channels\ChannelLimits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Visitors chatting with an agent on its public page. Each visitor's chat
 * is an agent conversation of its own (origin `hosted`, no member), visible
 * to the team in the app.
 *
 * Visitors are strangers, so a page's conversations are read-only by
 * default (every write is refused); a page that allows actions still has
 * each one approved by the team. Turns run on the queue like any chat
 * turn and are charged to the workspace; the page's daily limit and the
 * per-conversation cap bound what a visitor can spend.
 */
class HostedChat
{
    /**
     * Recorded on the turn's `Run`: nobody who can answer an agent's
     * question is reading along, so it isn't offered (`ToolRegistry`).
     */
    public const string TRIGGER_TYPE = 'hosted';

    public function __construct(
        private readonly CreateAgentSessionAction $createSession,
        private readonly AgentRunner $runner,
        private readonly HostedPages $pages,
        private readonly KnowledgeCitations $citations,
        private readonly ChannelLimits $limits,
    ) {}

    public function start(ChannelDeployment $page, string $visitorKey): ChannelConversation
    {
        return DB::transaction(function () use ($page, $visitorKey): ChannelConversation {
            $session = $this->createSession->execute($page->agent, null, 'Visitor on '.($page->settings['title'] ?? $page->agent->name));

            $session->forceFill([
                'origin' => Channel::Hosted,
                'autonomy_mode' => ($page->settings['allow_actions'] ?? false) ? AutonomyMode::Ask : AutonomyMode::ReadOnly,
            ])->save();

            return ChannelConversation::query()->create([
                'workspace_id' => $page->workspace_id,
                'deployment_id' => $page->id,
                'agent_session_id' => $session->id,
                'channel' => Channel::Hosted,
                'connection_type' => $page->connection_type,
                'connection_id' => $page->connection_id,
                'thread_key' => (string) Str::uuid(),
                'context' => ['visitor' => $visitorKey],
                'last_inbound_at' => now(),
            ]);
        });
    }

    /**
     * Starts the agent's turn on `$text`.
     *
     * @throws HostedChatLimitReached when the page or the conversation has had its share for now
     * @throws RunStateException when the agent is still answering the last message
     */
    public function send(ChannelDeployment $page, ChannelConversation $conversation, string $text): Run
    {
        $session = $conversation->session;

        $sent = $session->messages()->where('role', AgentMessageRole::User)->count();

        if ($sent >= (int) config('channels.hosted.messages_per_conversation')) {
            throw HostedChatLimitReached::conversation();
        }

        $dailyKey = "hosted-page:{$page->id}:".now()->toDateString();

        if (RateLimiter::tooManyAttempts($dailyKey, $this->pages->dailyLimit($page))) {
            throw HostedChatLimitReached::page();
        }

        if ($this->limits->reached($page->agent, Channel::Hosted)) {
            throw HostedChatLimitReached::month();
        }

        $run = $this->runner->beginTurn($session, $text, self::TRIGGER_TYPE);

        RateLimiter::hit($dailyKey, 86_400);
        $conversation->forceFill(['last_inbound_at' => now()])->save();

        RunAgentTurnJob::dispatch($run->id);

        return $run;
    }

    /**
     * The visitor's view of their conversation: what they and the agent
     * said, and where the latest turn is.
     *
     * @return array{messages: list<array{id: string, role: string, content: string, created_at: string|null}>, status: string, error: string|null}
     */
    public function transcript(ChannelConversation $conversation): array
    {
        $session = $conversation->session;

        $messages = $session->messages()
            ->whereIn('role', [AgentMessageRole::User, AgentMessageRole::Assistant])
            ->oldest('id')
            ->get()
            ->filter(fn (AgentMessage $message): bool => trim((string) $message->content) !== '')
            ->map(fn (AgentMessage $message): array => [
                'id' => $message->id,
                'role' => $message->role->value,
                'content' => $message->role === AgentMessageRole::Assistant
                    ? $this->citations->plain((string) $message->content, $message->citations)
                    : (string) $message->content,
                'created_at' => $message->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $run = $session->runs()->latest('created_at')->latest('id')->first();

        return [
            'messages' => $messages,
            'status' => match ($run?->status) {
                null => 'idle',
                RunStatus::Pending, RunStatus::Running => 'answering',
                RunStatus::AwaitingApproval, RunStatus::AwaitingCallback => 'waiting',
                RunStatus::Failed => 'failed',
                default => 'idle',
            },
            'error' => $run?->status === RunStatus::Failed ? 'Something went wrong while answering. Please try again.' : null,
        ];
    }
}
