<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Mentions of the App', 'Lists the messages in a channel that mention the connected app (@name).', ActionEffect::Read)]
#[Trigger('Slack: App mentioned', 'Starts the flow when someone mentions the app (@name) in the channel.', itemsPath: 'mentions', newestFirst: true)]
class SlackListMentionsNode extends AbstractSlackNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a read looks for mentions.
     */
    private const int LOOKBACK_HOURS = 6;

    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'The channel to watch. Pick one, or enter a channel ID.', 'C0123456789')),
            'mentioned_within_hours' => Field::integer('Mentioned within (hours)', 'Only mentions this recent.', 24, 1, 720),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $appUser = (string) $this->get($run, 'auth.test', $config)['user_id'];

        $history = $this->get($run, 'conversations.history', $config, [
            'channel' => $config['channel'],
            'oldest' => now()->subHours((int) ($config['mentioned_within_hours'] ?? 24))->getTimestamp(),
            'limit' => 200,
        ]);

        $mentions = [];

        foreach ((array) ($history['messages'] ?? []) as $message) {
            if (is_array($message) && ! isset($message['bot_id']) && str_contains((string) ($message['text'] ?? ''), "<@{$appUser}") && ($message['subtype'] ?? null) === null) {
                $mentions[] = [...$message, 'channel' => $config['channel']];
            }
        }

        return ['mentions' => $mentions];
    }

    /**
     * Look back the full window, whatever the node is set to.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'mentioned_within_hours' => self::LOOKBACK_HOURS];
    }

    /**
     * The message timestamp is the mention's id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['ts'] ?? '');
    }
}
