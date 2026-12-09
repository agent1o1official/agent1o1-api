<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Chat', 'Gets a chat\'s title, kind, description, member count and pinned message.', ActionEffect::Read)]
class TelegramGetChatNode extends AbstractTelegramNode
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
        $info = (array) $this->call($run, $config, 'getChat', ['chat_id' => $chat]);

        return [
            'chat_id' => $info['id'] ?? $chat,
            'type' => $info['type'] ?? null,
            'title' => $info['title'] ?? (trim(($info['first_name'] ?? '').' '.($info['last_name'] ?? '')) ?: null),
            'username' => $info['username'] ?? null,
            'description' => $info['description'] ?? $info['bio'] ?? null,
            'invite_link' => $info['invite_link'] ?? null,
            'is_forum' => $info['is_forum'] ?? false,
            'pinned_message_id' => data_get($info, 'pinned_message.message_id'),
            'slow_mode_delay' => $info['slow_mode_delay'] ?? null,
            'linked_chat_id' => $info['linked_chat_id'] ?? null,
        ];
    }
}
