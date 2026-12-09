<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Me', 'Reads the connected monday.com user and account. Checks the connection works.', ActionEffect::Read)]
class MondayGetMeNode extends AbstractMondayNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = (array) ($this->monday($run, $config, '{ me { id name email account { id name } } }')['me'] ?? []);

        return ['id' => isset($me['id']) ? (string) $me['id'] : null, 'name' => $me['name'] ?? null, 'email' => $me['email'] ?? null, 'account' => data_get($me, 'account.name')];
    }
}
