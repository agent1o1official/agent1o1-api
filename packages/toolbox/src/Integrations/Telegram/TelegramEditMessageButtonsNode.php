<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Edit Message Buttons', 'Replaces or removes the buttons under a message the bot sent, without touching its text.', ActionEffect::Write)]
class TelegramEditMessageButtonsNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'message_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'message_id' => Field::integer('Message id'),
                'buttons' => Field::json('Buttons', 'The buttons to show now. Leave empty to remove them.', 'array'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $markup = $this->replyMarkup($config) ?? ['inline_keyboard' => []];

        $this->call($run, $config, 'editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $this->requiredInt($config, 'message_id', 'The message id'), 'reply_markup' => $markup]);

        return ['edited' => true, 'chat_id' => $chat, 'message_id' => (int) $config['message_id']];
    }
}
