<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Set Chat Title', 'Renames a group or channel the bot is an admin of.', ActionEffect::Write)]
class TelegramSetChatTitleNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'title'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'title' => Field::text('New title', '1 to 128 characters.'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $title = $this->requiredString($config, 'title', 'The title');

        if (mb_strlen($title) > 128) {
            throw new InvalidArgumentException('The title is over Telegram\'s limit of 128 characters.');
        }

        $this->call($run, $config, 'setChatTitle', ['chat_id' => $chat, 'title' => $title]);

        return ['chat_id' => $chat, 'title' => $title];
    }
}
