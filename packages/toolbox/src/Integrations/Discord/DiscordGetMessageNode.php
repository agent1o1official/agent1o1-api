<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Message', 'Gets one message by its id.', ActionEffect::Read)]
class DiscordGetMessageNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'message_id' => Field::required(Field::text('Message id', null, '123456789012345678')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');
        $message = $this->id($config, 'message_id', 'The message');

        return $this->shapeMessage((array) $this->discord($run, $config, 'GET', "/channels/{$channel}/messages/{$message}"));
    }
}
