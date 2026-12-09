<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Dice', 'Sends an animated die, dart, ball, bowling pin or slot machine with a random result.', ActionEffect::External)]
class TelegramSendDiceNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'emoji' => Field::select('Kind', ['🎲' => 'Dice', '🎯' => 'Dart', '🏀' => 'Basketball', '⚽' => 'Football', '🎳' => 'Bowling', '🎰' => 'Slot machine'], null, '🎲'),
                ...$this->sendFields(formatting: false, buttons: false),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $message = (array) $this->call($run, $config, 'sendDice', ['chat_id' => $chat, 'emoji' => (string) ($config['emoji'] ?? '🎲'), ...$this->sendOptions($config, formatting: false)]);

        return [...$this->shapeMessage($message), 'emoji' => data_get($message, 'dice.emoji'), 'value' => data_get($message, 'dice.value')];
    }
}
