<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Pinned Messages', 'Lists the pinned messages of a channel.', ActionEffect::Read)]
class DiscordListPinnedMessagesNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');
        $messages = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/channels/{$channel}/pins"), 'is_array'));

        return ['messages' => array_map(fn (array $message): array => $this->shapeMessage($message), $messages), 'count' => count($messages), 'channel_id' => $channel];
    }
}
