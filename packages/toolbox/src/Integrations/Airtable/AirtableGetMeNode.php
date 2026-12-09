<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Me', 'Reads the connected Airtable user and the scopes of the token. Checks the connection works.', ActionEffect::Read)]
class AirtableGetMeNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = $this->airtable($run, $config, 'GET', '/meta/whoami');

        return ['id' => $me['id'] ?? null, 'email' => $me['email'] ?? null, 'scopes' => array_values((array) ($me['scopes'] ?? []))];
    }
}
