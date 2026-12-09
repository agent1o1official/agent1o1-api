<?php

namespace App\Nodes\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Pin Message', 'Pins a message in a chat the bot is an admin of.', ActionEffect::Write)]
class TelegramPinChatMessageNode extends AbstractTelegramNode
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
                'silent' => Field::advanced(Field::boolean('Pin silently', 'Do not notify the members.')),
            ],
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $chat = $this->chat($config);

        $this->call($run, $config, 'pinChatMessage', ['chat_id' => $chat, 'message_id' => $this->requiredInt($config, 'message_id', 'The message id'), 'disable_notification' => filter_var($config['silent'] ?? false, FILTER_VALIDATE_BOOLEAN) ?: null]);

        return ['pinned' => true, 'chat_id' => $chat, 'message_id' => (int) $config['message_id']];
    }
}
