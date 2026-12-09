<?php

namespace App\Nodes\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Bot Commands', 'Lists the commands in the bot\'s menu.', ActionEffect::Read)]
class TelegramGetMyCommandsNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $commands = array_values(array_filter((array) $this->call($run, $config, 'getMyCommands'), 'is_array'));

        return ['commands' => $commands, 'count' => count($commands)];
    }
}
