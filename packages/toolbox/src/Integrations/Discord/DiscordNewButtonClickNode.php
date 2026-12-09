<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('Button Clicked', 'Starts a flow when someone presses a button (or picks from a menu) under a message the bot sent. Give the button a custom_id in "Send Message". Needs instant delivery (the bot\'s Interactions URL), and the connection must hold the Application ID and Public key.', ActionEffect::Read)]
#[Trigger('Discord: Button clicked', 'Starts the flow when someone presses a button under a message the bot sent.')]
class DiscordNewButtonClickNode extends AbstractDiscordInteractionTriggerNode
{
    public function kind(): string
    {
        return 'button_click';
    }

    protected function filterFields(): array
    {
        return [
            'custom_id' => Field::text('Only this button', 'The button\'s custom_id. End with * to match a prefix, e.g. approve:*. Leave empty for any button.', 'approve:*'),
            'channel_id' => Field::advanced(Field::text('Only in this channel', 'A channel id.')),
        ];
    }

    protected function matches(array $item, array $config): bool
    {
        $expected = trim((string) ($config['custom_id'] ?? ''));
        $id = (string) ($item['custom_id'] ?? '');
        $channel = trim((string) ($config['channel_id'] ?? ''));

        return ($expected === '' || (str_ends_with($expected, '*') ? str_starts_with($id, substr($expected, 0, -1)) : $id === $expected))
            && ($channel === '' || (string) ($item['channel_id'] ?? '') === $channel);
    }
}
