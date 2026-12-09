<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unpin All Messages', 'Unpins every pinned message in a chat.', ActionEffect::Write)]
class TelegramUnpinAllChatMessagesNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);

        $this->call($run, $config, 'unpinAllChatMessages', ['chat_id' => $chat]);

        return ['unpinned' => true, 'chat_id' => $chat];
    }
}
