<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Senders', 'Lists the verified senders emails can be sent from.', ActionEffect::Read)]
class BrevoListSendersNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $senders = array_values(array_filter((array) data_get((array) $this->brevo($run, $config, 'GET', '/senders'), 'senders', []), 'is_array'));

        return ['senders' => array_map(fn (array $sender): array => ['id' => $sender['id'] ?? null, 'name' => $sender['name'] ?? null, 'email' => $sender['email'] ?? null, 'active' => $sender['active'] ?? null], $senders), 'count' => count($senders)];
    }
}
