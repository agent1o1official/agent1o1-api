<?php

namespace App\Nodes\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Bot Commands', 'Empties the bot\'s command menu.', ActionEffect::Write)]
class TelegramDeleteMyCommandsNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $this->call($run, $config, 'deleteMyCommands');

        return ['deleted' => true];
    }
}
