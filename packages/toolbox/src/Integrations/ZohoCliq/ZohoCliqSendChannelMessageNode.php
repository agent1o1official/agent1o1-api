<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCliq;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Channel Message', 'Posts a message to a channel, as you or as a bot.', ActionEffect::External)]
class ZohoCliqSendChannelMessageNode extends AbstractZohoCliqNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required($this->channelField()),
            'text' => Field::required(Field::textarea('Message')),
            'bot' => Field::advanced(Field::text('Send as bot', 'The unique name of a bot in the organization. Empty posts as you.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $name = $this->channelName($config);
        $bot = filled($config['bot'] ?? null) ? $this->channelName($config, 'bot') : null;

        $sent = $this->cliq($run, $config, 'POST', "/channelsbyname/{$name}/message", array_filter(['bot_unique_name' => $bot], fn (mixed $value): bool => $value !== null), ['text' => $this->requiredString($config, 'text', 'The message')]);

        return ['sent' => true, 'channel' => $name, 'id' => isset($sent['message_id']) ? (string) $sent['message_id'] : (isset($sent['id']) ? (string) $sent['id'] : null)];
    }
}
