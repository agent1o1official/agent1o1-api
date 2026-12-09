<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Edit Message', 'Changes the text, embed or buttons of a message the bot posted.', ActionEffect::Write)]
class DiscordEditMessageNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'message_id' => Field::required(Field::text('Message id', 'From the Send Message step or a trigger.', '123456789012345678')),
            ...$this->messageFields(reply: false),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');
        $message = $this->id($config, 'message_id', 'The message');
        $body = $this->messageBody($config, allowEmpty: true);
        unset($body['message_reference'], $body['tts']);

        return $this->shapeMessage((array) $this->discord($run, $config, 'PATCH', "/channels/{$channel}/messages/{$message}", $body));
    }
}
