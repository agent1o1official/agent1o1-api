<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Sender Signatures', 'Lists the confirmed sender signatures. Needs the Account API token on the connection.', ActionEffect::Read)]
class PostmarkListSendersNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->postmark($run, $config, 'GET', '/senders', query: ['count' => 500, 'offset' => 0], account: true);
        $senders = array_values(array_filter((array) ($found['SenderSignatures'] ?? []), 'is_array'));

        return ['senders' => array_map(fn (array $sender): array => ['id' => $sender['ID'] ?? null, 'email' => $sender['EmailAddress'] ?? null, 'name' => $sender['Name'] ?? null, 'confirmed' => $sender['Confirmed'] ?? null, 'domain' => $sender['Domain'] ?? null], $senders), 'count' => count($senders)];
    }
}
