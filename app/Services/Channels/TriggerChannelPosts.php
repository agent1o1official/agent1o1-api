<?php

namespace App\Services\Channels;

use App\Contracts\Channels\SlackWorkspace;
use App\Enums\Channels\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Jobs\Agents\RunAgentTurnJob;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Runs\Run;
use App\Models\Triggers\Trigger;
use App\Services\Agents\AgentRunner;
use Illuminate\Database\Eloquent\Model;

/**
 * A triggered agent that posts its reply on a channel instead of only in the
 * app: "every Monday, summarise last week's runs and post it to #ops". The
 * trigger's `config.post_to` names one of the agent's Slack deployments and
 * the Slack channel to post in (`place`; a channel deployment's own channel
 * when it has one).
 *
 * The turn becomes a channel conversation like any other, so everything a
 * Slack turn does applies (`DeliverChannelReplies`): the reply, an error,
 * approve/decline buttons, a question. Its first post starts a thread, and a
 * reply in that thread carries the conversation on (`SlackAdapter::post()`).
 * When the deployment is gone or switched off, or the agent has used its
 * monthly credits for the channel (`ChannelLimits`), the agent runs in the
 * app as any trigger does, rather than not at all. What it spends counts
 * towards the channel's credits, like a conversation there.
 */
class TriggerChannelPosts
{
    /**
     * The channels a trigger's agent can post into: one whose place a
     * channel id names, and that can post where nobody wrote first.
     *
     * @var list<Channel>
     */
    public const array CHANNELS = [Channel::Slack];

    public function __construct(
        private readonly AgentRunner $runner,
        private readonly ChannelOutbox $outbox,
        private readonly ChannelLimits $limits,
    ) {}

    /**
     * Where `$trigger` posts `$agent`'s reply, or null when it doesn't, or
     * can no longer.
     *
     * @return array{deployment: ChannelDeployment, place: string, place_name: string|null}|null
     */
    public function destinationFor(Trigger $trigger, Agent $agent): ?array
    {
        $postTo = $trigger->config['post_to'] ?? null;

        if (! is_array($postTo) || ! filled($postTo['deployment_id'] ?? null)) {
            return null;
        }

        $deployment = ChannelDeployment::query()
            ->live()
            ->where('agent_id', $agent->id)
            ->where('workspace_id', $trigger->workspace_id)
            ->whereIn('channel', array_map(fn (Channel $channel): string => $channel->value, self::CHANNELS))
            ->find($postTo['deployment_id']);

        // Past the agent's monthly credits for the channel, it answers in
        // the app only, as it would refuse a message there.
        if ($deployment === null || ! $deployment->connection instanceof SlackWorkspace || ! app(ChannelAvailability::class)->canReceive($deployment) || $this->limits->reached($agent, $deployment->channel)) {
            return null;
        }

        $place = self::placeFor($deployment, $postTo['place'] ?? null);

        if ($place === null) {
            return null;
        }

        return [
            'deployment' => $deployment,
            'place' => $place,
            'place_name' => filled($postTo['place_name'] ?? null) ? (string) $postTo['place_name'] : $deployment->external_name,
        ];
    }

    /**
     * The channel to post in: a channel deployment's own channel, else the
     * one picked.
     */
    public static function placeFor(ChannelDeployment $deployment, mixed $picked): ?string
    {
        if ($deployment->scope === DeploymentScope::Channel && filled($deployment->external_ref)) {
            return $deployment->external_ref;
        }

        return is_string($picked) && trim($picked) !== '' ? trim($picked) : null;
    }

    /**
     * Starts the agent's turn in `$session` as a conversation in the
     * destination's channel, and returns its run. The turn runs from the
     * queue like a channel message's, and is posted when it finishes.
     *
     * @param  array{deployment: ChannelDeployment, place: string, place_name: string|null}  $destination
     */
    public function start(Trigger $trigger, AgentSession $session, array $destination, string $message): Run
    {
        $deployment = $destination['deployment'];
        /** @var SlackWorkspace&Model $connection */
        $connection = $deployment->connection;

        $run = $this->runner->beginTurn($session, $message, $trigger->type->value);

        $session->forceFill(['origin' => $deployment->channel])->save();

        $conversation = ChannelConversation::query()->create([
            'workspace_id' => $deployment->workspace_id,
            'deployment_id' => $deployment->id,
            'agent_session_id' => $session->id,
            'channel' => $deployment->channel,
            'connection_type' => $connection->getMorphClass(),
            'connection_id' => $connection->getKey(),
            // Until the first post gives the thread its real key.
            'thread_key' => "{$destination['place']}:trigger:{$run->id}",
            'context' => array_filter([
                'team_id' => $connection->slackTeamId(),
                'channel' => $destination['place'],
                'channel_name' => $destination['place_name'],
                'trigger_id' => $trigger->id,
            ], fn (mixed $value): bool => $value !== null),
        ]);

        // Marks the turn as the channel's, so its reply is posted there.
        $this->outbox->mark($conversation, ReplyKeys::turn($run->id));

        RunAgentTurnJob::dispatch($run->id);

        return $run;
    }
}
