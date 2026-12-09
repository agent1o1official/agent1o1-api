<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Set Chat Description', 'Changes the description of a group or channel the bot is an admin of.', ActionEffect::Write)]
class TelegramSetChatDescriptionNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'description' => Field::textarea('New description', 'Up to 255 characters. Empty removes it.'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $description = (string) ($config['description'] ?? '');

        if (mb_strlen($description) > 255) {
            throw new InvalidArgumentException('The description is over Telegram\'s limit of 255 characters.');
        }

        $this->call($run, $config, 'setChatDescription', ['chat_id' => $chat, 'description' => $description]);

        return ['chat_id' => $chat, 'description' => $description];
    }
}
