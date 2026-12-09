<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('Bot Added or Removed', 'Starts a flow when the bot is added to, or removed from, a chat, or its rights there change. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: Bot added or removed', 'Starts the flow when the bot is added to, removed from or blocked in a chat.')]
class TelegramBotChatStatusNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'my_chat_member';
    }

    protected function filterFields(): array
    {
        return [
            ...parent::filterFields(),
            'change' => Field::select('When the bot is', ['any' => 'Added or removed', 'added' => 'Added to a chat', 'removed' => 'Removed or blocked'], null, 'any'),
        ];
    }

    protected function wants(array $item, array $config): bool
    {
        if (! parent::wants($item, $config)) {
            return false;
        }

        return match ((string) ($config['change'] ?? 'any')) {
            'added' => ($item['added'] ?? false) === true,
            'removed' => ($item['removed'] ?? false) === true,
            default => true,
        };
    }
}
