<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Ban Member', 'Removes someone from a group or channel and stops them coming back, optionally for a while and deleting their messages.', ActionEffect::Destructive)]
class TelegramBanChatMemberNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'user_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'user_id' => Field::integer('Person id', 'Their numeric Telegram id.'),
                'ban_hours' => Field::integer('Ban for (hours)', 'Leave empty for good. Under 30 seconds or over 366 days counts as for good.', null, 1, 8784),
                'revoke_messages' => Field::boolean('Delete their messages', 'Remove everything they sent in the chat.'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $user = $this->requiredInt($config, 'user_id', 'The person id');

        $this->call($run, $config, 'banChatMember', [
            'chat_id' => $chat,
            'user_id' => $user,
            'until_date' => is_numeric($config['ban_hours'] ?? null) ? now()->addHours((int) $config['ban_hours'])->getTimestamp() : null,
            'revoke_messages' => filter_var($config['revoke_messages'] ?? false, FILTER_VALIDATE_BOOLEAN) ?: null,
        ]);

        return ['banned' => true, 'chat_id' => $chat, 'user_id' => $user];
    }
}
