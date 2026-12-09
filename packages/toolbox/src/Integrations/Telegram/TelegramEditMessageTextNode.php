<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Edit Message Text', 'Changes the text (and the buttons) of a message the bot sent.', ActionEffect::Write)]
class TelegramEditMessageTextNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'message_id', 'text'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'message_id' => Field::integer('Message id', 'From the Send Message step or a trigger.'),
                'text' => Field::textarea('New text', 'Up to 4096 characters.'),
                'parse_mode' => Field::advanced(Field::select('Format', ['none' => 'Plain text', 'HTML' => 'HTML', 'MarkdownV2' => 'MarkdownV2', 'Markdown' => 'Markdown'], null, 'none')),
                'buttons' => Field::advanced(Field::json('Buttons', 'The buttons to show now, as in Send Message. Leave empty to remove them.', 'array')),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $options = $this->sendOptions($config);
        $result = $this->call($run, $config, 'editMessageText', [
            'chat_id' => $chat,
            'message_id' => $this->requiredInt($config, 'message_id', 'The message id'),
            'text' => $this->text($config),
            'parse_mode' => $options['parse_mode'],
            'reply_markup' => $options['reply_markup'] ?? ['inline_keyboard' => []],
        ]);

        return is_array($result) ? $this->shapeMessage($result) : ['edited' => true, 'chat_id' => $chat, 'message_id' => (int) $config['message_id']];
    }
}
