<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Delete Messages in Bulk', 'Deletes 2 to 100 messages at once. Discord only allows it for messages less than 14 days old.', ActionEffect::Destructive)]
class DiscordBulkDeleteMessagesNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'message_ids' => Field::required(Field::list('Message ids', 'Between 2 and 100.', '123456789012345678')),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');
        $ids = array_values(array_unique(array_map(fn (string $id): string => (string) $this->id(['id' => $id], 'id', 'A message'), $this->csv($this->decoded($config['message_ids'] ?? null) ?? []))));

        if (count($ids) < 2 || count($ids) > 100) {
            throw new InvalidArgumentException('Bulk delete takes between 2 and 100 message ids. Use Delete Message for one.');
        }

        $this->discord($run, $config, 'POST', "/channels/{$channel}/messages/bulk-delete", ['messages' => $ids], reason: $config['reason'] ?? null);

        return ['deleted' => true, 'channel_id' => $channel, 'message_ids' => $ids, 'count' => count($ids)];
    }
}
