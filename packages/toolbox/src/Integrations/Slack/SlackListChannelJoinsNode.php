<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Channel Joins', 'Lists the people who joined a channel lately.', ActionEffect::Read)]
#[Trigger('Slack: Person joined channel', 'Starts the flow when someone joins the channel.', itemsPath: 'joins', pollMinutes: 10, newestFirst: true)]
class SlackListChannelJoinsNode extends AbstractSlackNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a read looks for people who joined.
     */
    private const int LOOKBACK_HOURS = 6;

    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'The channel to watch. Pick one, or enter a channel ID.', 'C0123456789')),
            'joined_within_hours' => Field::integer('Joined within (hours)', 'Only people who joined this recently.', 24, 1, 720),
        ];
    }

    /**
     * Slack posts a "joined the channel" message when someone joins; the
     * history holds them.
     */
    public function execute(RunContext $run, array $config, array $context): array
    {
        $history = $this->get($run, 'conversations.history', $config, [
            'channel' => $config['channel'],
            'oldest' => now()->subHours((int) ($config['joined_within_hours'] ?? 24))->getTimestamp(),
            'limit' => 200,
        ]);

        $joins = [];

        foreach ((array) ($history['messages'] ?? []) as $message) {
            if (is_array($message) && ($message['subtype'] ?? null) === 'channel_join' && filled($message['user'] ?? null)) {
                $joins[] = [
                    'channel' => $config['channel'],
                    'user' => $message['user'],
                    'ts' => $message['ts'] ?? null,
                    'inviter' => $message['inviter'] ?? null,
                ];
            }
        }

        return ['joins' => $joins];
    }

    /**
     * A person joining is named by the channel, the person and the moment.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['channel'] ?? '').':'.($item['user'] ?? '').':'.($item['ts'] ?? '');
    }

    /**
     * Look back the full window, whatever the node is set to.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'joined_within_hours' => self::LOOKBACK_HOURS];
    }
}
