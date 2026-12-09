<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Carbon\CarbonImmutable;

#[Node('Schedule Message', 'Posts a message at a later time.', ActionEffect::External)]
class SlackScheduleMessageNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'text' => Field::required(Field::textarea('Message', 'Supports Slack mrkdwn and {{templates}}.')),
            'post_at' => Field::required(Field::datetime('Send at', 'A time in the future, up to 120 days ahead.')),
            'thread_ts' => Field::advanced(Field::text('Reply in thread', 'The parent message timestamp (ts) to reply under.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'chat.scheduleMessage', $config, array_filter([
            'channel' => $config['channel'],
            'text' => $config['text'],
            'post_at' => CarbonImmutable::parse((string) $config['post_at'])->getTimestamp(),
            'thread_ts' => $config['thread_ts'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''));
    }
}
