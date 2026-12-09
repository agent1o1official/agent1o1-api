<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Chat Administrators', 'Lists the admins of a group or channel (not including bots).', ActionEffect::Read)]
class TelegramGetChatAdministratorsNode extends AbstractTelegramNode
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
        $admins = (array) $this->call($run, $config, 'getChatAdministrators', ['chat_id' => $chat]);

        $admins = array_values(array_filter(array_map(fn (mixed $admin): array => [
            'user_id' => data_get($admin, 'user.id'),
            'username' => data_get($admin, 'user.username'),
            'name' => trim((string) data_get($admin, 'user.first_name').' '.(string) data_get($admin, 'user.last_name')) ?: null,
            'is_bot' => data_get($admin, 'user.is_bot', false),
            'status' => data_get($admin, 'status'),
            'custom_title' => data_get($admin, 'custom_title'),
        ], $admins), fn (array $admin): bool => $admin['is_bot'] !== true));

        return ['chat_id' => $chat, 'administrators' => $admins, 'count' => count($admins)];
    }
}
