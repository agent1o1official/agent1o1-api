<?php

namespace App\Services\Channels;

use App\Contracts\Channels\ChannelConnection;
use App\Enums\Channels\DeploymentScope;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Picks the agent that answers a message, most specific first:
 *
 * 1. The thread's agent, when the thread is already a conversation (naming
 *    a different agent there is refused: a thread is with one agent).
 * 2. An agent named in the message: `ask <agent> …`.
 * 3. The agent that owns the channel it was posted in.
 * 4. The connection's default agent.
 *
 * DMs go to the default agent where the connection's DMs are for agents (an
 * agent's own Slack app, Teams, Discord); on the platform's Slack app only 1
 * and 2 apply, and every other DM is the assistant's. Anywhere else with no
 * answer, the person is asked which agent they meant.
 */
class DeploymentRouter
{
    /**
     * Most agents offered when asking which one was meant.
     */
    public const int MAX_CHOICES = 10;

    public function route(InboundMessage $message): RoutedMessage
    {
        $live = ChannelDeployment::query()
            ->onConnection($message->connection)
            ->where('channel', $message->channel)
            ->live()
            ->with('agent')
            ->get();

        [$named, $rest] = $this->named($message, $live);

        $conversation = ChannelConversation::query()
            ->onConnection($message->connection)
            ->where('thread_key', $message->threadKey)
            ->with(['session', 'deployment'])
            ->first();

        if ($conversation !== null) {
            return $this->continueThread($message, $conversation, $live, $named, $rest);
        }

        if ($named !== null) {
            return new RoutedMessage(RoutedMessage::ROUTED, $rest, $named);
        }

        $connection = $message->connection;

        if ($message->isDirect && ! ($connection instanceof ChannelConnection && $connection->directMessagesGoToAgents())) {
            return new RoutedMessage(RoutedMessage::NOT_FOR_AGENTS, $message->text);
        }

        $deployment = $live->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Channel && $d->external_ref === $message->place)
            ?? $live->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Default);

        if ($deployment !== null) {
            return new RoutedMessage(RoutedMessage::ROUTED, $message->text, $deployment);
        }

        if ($live->isEmpty()) {
            return new RoutedMessage($this->pausedHere($message) ? RoutedMessage::PAUSED : RoutedMessage::NO_AGENTS, $message->text);
        }

        $choices = $live->unique('agent_id')->sortBy(fn (ChannelDeployment $d): string => Str::lower($d->agent->name))->take(self::MAX_CHOICES)->values();

        return new RoutedMessage(RoutedMessage::CHOOSE, $message->text, choices: $choices);
    }

    /**
     * The deployment to use for `$agentId` in `$place`: its channel there,
     * else its default, else any other.
     *
     * @param  Collection<int, ChannelDeployment>  $live
     */
    public function preferredFor(Collection $live, string $agentId, string $place): ?ChannelDeployment
    {
        $own = $live->where('agent_id', $agentId);

        return $own->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Channel && $d->external_ref === $place)
            ?? $own->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Default)
            ?? $own->first();
    }

    /**
     * @param  Collection<int, ChannelDeployment>  $live
     */
    private function continueThread(InboundMessage $message, ChannelConversation $conversation, Collection $live, ?ChannelDeployment $named, string $rest): RoutedMessage
    {
        $agentId = $conversation->session->agent_id;

        if ($named !== null && $named->agent_id !== $agentId) {
            return new RoutedMessage(RoutedMessage::THREAD_TAKEN, $message->text, $named, $conversation);
        }

        $deployment = $conversation->deployment !== null && $live->contains('id', $conversation->deployment->id)
            ? $live->firstWhere('id', $conversation->deployment->id)
            : $this->preferredFor($live, $agentId, $message->place);

        if ($deployment === null) {
            return new RoutedMessage($this->pausedHere($message) ? RoutedMessage::PAUSED : RoutedMessage::UNAVAILABLE, $message->text, conversation: $conversation);
        }

        return new RoutedMessage(RoutedMessage::ROUTED, $named !== null ? $rest : $message->text, $deployment, $conversation);
    }

    /**
     * Whether agents are deployed on the message's connection but the
     * platform has paused the channel for them, so the message is left
     * unanswered instead of being told no agent is set up.
     */
    private function pausedHere(InboundMessage $message): bool
    {
        return ChannelDeployment::query()
            ->onConnection($message->connection)
            ->where('channel', $message->channel)
            ->where('enabled', true)
            ->whereHas('agent')
            ->exists();
    }

    /**
     * The agent an `ask <agent> …` message names, matched against deployed
     * agents' names and slugs, longest first (so "Sales Bot EU" wins over
     * "Sales Bot"), and the rest of the message. Not a command when no
     * deployed agent matches: "ask Sam about it" stays a message.
     *
     * @param  Collection<int, ChannelDeployment>  $live
     * @return array{0: ChannelDeployment|null, 1: string}
     */
    private function named(InboundMessage $message, Collection $live): array
    {
        if (preg_match('/^\s*ask\s+(.+)$/isu', $message->text, $match) !== 1) {
            return [null, $message->text];
        }

        $remainder = $match[1];

        $candidates = $live
            ->unique('agent_id')
            ->flatMap(fn (ChannelDeployment $d): array => [[$d->agent_id, $d->agent->name], [$d->agent_id, (string) $d->agent->slug]])
            ->filter(fn (array $candidate): bool => trim($candidate[1]) !== '')
            ->sortByDesc(fn (array $candidate): int => mb_strlen($candidate[1]));

        foreach ($candidates as [$agentId, $name]) {
            $pattern = '/^'.preg_quote($name, '/').'(?=$|[\s,.:;!?\-])/iu';

            if (preg_match($pattern, $remainder) === 1) {
                $rest = ltrim(mb_substr($remainder, mb_strlen($name)), " \t\n\r,.:;!?-");

                return [$this->preferredFor($live, $agentId, $message->place), $rest];
            }
        }

        return [null, $message->text];
    }
}
