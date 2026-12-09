<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Channels by Creation Time', 'Lists the channels made recently, newest first.', ActionEffect::Read)]
#[Trigger('Slack: New channel', 'Starts the flow when a channel is created in the workspace.', itemsPath: 'channels', pollMinutes: 15, newestFirst: true)]
class SlackListNewChannelsNode extends AbstractSlackNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * Pages of 200 channels read at most, so a huge workspace costs a few calls.
     */
    private const int MAX_PAGES = 5;

    /**
     * How recently a channel must have been made to count as new.
     */
    private const int NEW_WITHIN_HOURS = 24;

    protected function configFields(): array
    {
        return [
            'types' => Field::select('Channel types', ['public_channel' => 'Public channels', 'public_channel,private_channel' => 'Public and private'], null, 'public_channel'),
            'created_within_hours' => Field::integer('Made within (hours)', 'Only channels made this recently.', 24, 1, 8760),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $since = now()->subHours((int) ($config['created_within_hours'] ?? self::NEW_WITHIN_HOURS))->getTimestamp();
        $channels = [];
        $cursor = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $response = $this->get($run, 'conversations.list', $config, array_filter([
                'types' => $config['types'] ?? 'public_channel',
                'exclude_archived' => 'true',
                'limit' => 200,
                'cursor' => $cursor,
            ], fn ($value) => $value !== null));

            foreach ((array) ($response['channels'] ?? []) as $channel) {
                if (is_array($channel) && (int) ($channel['created'] ?? 0) >= $since) {
                    $channels[] = $channel;
                }
            }

            $cursor = (string) ($response['response_metadata']['next_cursor'] ?? '');

            if ($cursor === '') {
                break;
            }
        }

        usort($channels, fn (array $a, array $b): int => ($b['created'] ?? 0) <=> ($a['created'] ?? 0));

        return ['channels' => $channels];
    }
}
