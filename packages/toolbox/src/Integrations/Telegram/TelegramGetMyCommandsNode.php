<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Bot Commands', 'Lists the commands in the bot\'s menu.', ActionEffect::Read)]
class TelegramGetMyCommandsNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $commands = array_values(array_filter((array) $this->call($run, $config, 'getMyCommands'), 'is_array'));

        return ['commands' => $commands, 'count' => count($commands)];
    }
}
