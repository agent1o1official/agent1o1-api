<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Bot Commands', 'Empties the bot\'s command menu.', ActionEffect::Write)]
class TelegramDeleteMyCommandsNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->call($run, $config, 'deleteMyCommands');

        return ['deleted' => true];
    }
}
