<?php

namespace App\Nodes\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Enums\Agents\ActionEffect;

#[Node('List Labels', 'Lists all labels in the user\'s mailbox.', ActionEffect::Read)]
class GmailListLabelsNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get($run, '/users/me/labels', $config);
    }
}
