<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Bot', 'Gets the bot\'s own id, username and what it can do.', ActionEffect::Read)]
class TelegramGetMeNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $bot = (array) $this->call($run, $config, 'getMe');

        return [
            'id' => $bot['id'] ?? null,
            'username' => $bot['username'] ?? null,
            'name' => $bot['first_name'] ?? null,
            'can_join_groups' => $bot['can_join_groups'] ?? null,
            'can_read_all_group_messages' => $bot['can_read_all_group_messages'] ?? null,
            'supports_inline_queries' => $bot['supports_inline_queries'] ?? null,
            'link' => isset($bot['username']) ? 'https://t.me/'.$bot['username'] : null,
        ];
    }
}
