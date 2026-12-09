<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Message', 'Posts a message to a channel as the bot, with optional embed, buttons and a reply.', ActionEffect::External)]
class DiscordSendMessageNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField('Channel', 'The channel to post in. Pick one, or map its id.')),
            ...$this->messageFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');

        return $this->shapeMessage((array) $this->discord($run, $config, 'POST', "/channels/{$channel}/messages", $this->messageBody($config)));
    }
}
