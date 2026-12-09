<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Senders', 'Lists the verified senders you can send from.', ActionEffect::Read)]
class SendGridListSendersNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->sendgrid($run, $config, 'GET', '/verified_senders');
        $senders = array_map(fn (array $sender): array => ['id' => $sender['id'] ?? null, 'email' => $sender['from_email'] ?? null, 'name' => $sender['from_name'] ?? null, 'reply_to' => $sender['reply_to'] ?? null, 'verified' => $sender['verified'] ?? false], array_values(array_filter((array) ($found['results'] ?? []), 'is_array')));

        return ['senders' => $senders, 'count' => count($senders)];
    }
}
