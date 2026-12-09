<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('Button Pressed', 'Starts a flow when someone presses a button with callback data under a message the bot sent. Answer it with "Answer Button Press" so the button stops spinning. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: Button pressed', 'Starts the flow when someone presses an inline button under a message the bot sent.')]
class TelegramNewCallbackQueryNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'callback_query';
    }

    protected function filterFields(): array
    {
        return [
            ...parent::filterFields(),
            'callback_data' => Field::text('Only this button', 'The button\'s data. End with * to match a prefix, e.g. approve:*. Leave empty for any button.', 'approve:*'),
        ];
    }

    protected function wants(array $item, array $config): bool
    {
        if (! parent::wants($item, $config)) {
            return false;
        }

        $expected = trim((string) ($config['callback_data'] ?? ''));
        $data = (string) ($item['data'] ?? '');

        return $expected === '' || (str_ends_with($expected, '*') ? str_starts_with($data, substr($expected, 0, -1)) : $data === $expected);
    }
}
