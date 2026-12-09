<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Delete Messages', 'Deletes up to 100 messages of a chat at once.', ActionEffect::Destructive)]
class TelegramDeleteMessagesNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'message_ids'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'message_ids' => Field::list('Message ids', 'Up to 100.', '123'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $ids = array_values(array_unique(array_map('intval', array_filter((array) ($this->decoded($config['message_ids'] ?? null) ?? []), 'is_numeric'))));

        if ($ids === [] || count($ids) > 100) {
            throw new InvalidArgumentException('Give between 1 and 100 message ids.');
        }

        $this->call($run, $config, 'deleteMessages', ['chat_id' => $chat, 'message_ids' => $ids]);

        return ['deleted' => true, 'chat_id' => $chat, 'message_ids' => $ids, 'count' => count($ids)];
    }
}
