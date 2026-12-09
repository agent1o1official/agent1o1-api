<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Message', 'Sends a text message to a chat, group or channel as the bot, with optional formatting, buttons and a reply.', ActionEffect::External)]
class TelegramSendMessageNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'text'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'text' => Field::textarea('Message', 'Up to 4096 characters.'),
                'disable_link_preview' => Field::advanced(Field::boolean('Disable link preview', 'Do not show a preview of the first link.')),
                ...$this->sendFields(),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);

        $message = $this->call($run, $config, 'sendMessage', [
            'chat_id' => $chat,
            'text' => $this->text($config),
            'link_preview_options' => filter_var($config['disable_link_preview'] ?? false, FILTER_VALIDATE_BOOLEAN) ? ['is_disabled' => true] : null,
            ...$this->sendOptions($config),
        ]);

        return $this->shapeMessage((array) $message);
    }
}
