<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('Slash Command Used', 'Starts a flow when someone uses one of the bot\'s slash commands. Add a command with "Register Slash Command". Needs instant delivery (the bot\'s Interactions URL), and the connection must hold the Application ID and Public key.', ActionEffect::Read)]
#[Trigger('Discord: Slash command used', 'Starts the flow when someone uses one of the bot\'s slash commands, with what they filled in.')]
class DiscordNewSlashCommandNode extends AbstractDiscordInteractionTriggerNode
{
    public function kind(): string
    {
        return 'slash_command';
    }

    protected function filterFields(): array
    {
        return [
            'command' => Field::text('Only this command', 'The command\'s name, without the slash. Leave empty for every command.', 'ticket'),
        ];
    }

    protected function matches(array $item, array $config): bool
    {
        $command = strtolower(ltrim(trim((string) ($config['command'] ?? '')), '/'));

        return $command === '' || ($item['command'] ?? null) === $command;
    }
}
