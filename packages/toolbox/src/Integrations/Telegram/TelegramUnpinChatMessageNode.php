<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unpin Message', 'Unpins one message, or the most recent pinned message when none is named.', ActionEffect::Write)]
class TelegramUnpinChatMessageNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'message_id' => Field::integer('Message id', 'Leave empty to unpin the most recent.'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);

        $this->call($run, $config, 'unpinChatMessage', ['chat_id' => $chat, 'message_id' => is_numeric($config['message_id'] ?? null) ? (int) $config['message_id'] : null]);

        return ['unpinned' => true, 'chat_id' => $chat];
    }
}
