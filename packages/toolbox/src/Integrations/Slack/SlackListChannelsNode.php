<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Channels', 'Lists channels in the Slack workspace, optionally filtered by type.', ActionEffect::Read)]
class SlackListChannelsNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'types' => Field::select('Channel types', ['public_channel' => 'Public channels', 'private_channel' => 'Private channels', 'public_channel,private_channel' => 'Public and private', 'im' => 'Direct messages', 'mpim' => 'Group direct messages'], default: 'public_channel'),
            'limit' => Field::integer('Limit', 'Maximum channels to return.', 100, 1, 1000),
            'cursor' => Field::advanced(Field::text('Cursor', 'next_cursor from a previous page.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, 'conversations.list', $config, array_filter([
            'types' => $config['types'] ?? null,
            'limit' => $config['limit'] ?? null,
            'cursor' => $config['cursor'] ?? null,
        ], fn ($value) => $value !== null));
    }
}
