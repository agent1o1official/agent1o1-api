<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unban Member', 'Lets a banned person join the chat again.', ActionEffect::Write)]
class TelegramUnbanChatMemberNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'user_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'user_id' => Field::integer('Person id'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $user = $this->requiredInt($config, 'user_id', 'The person id');

        // Without this a person who is in the chat would be removed by being "unbanned".
        $this->call($run, $config, 'unbanChatMember', ['chat_id' => $chat, 'user_id' => $user, 'only_if_banned' => true]);

        return ['unbanned' => true, 'chat_id' => $chat, 'user_id' => $user];
    }
}
