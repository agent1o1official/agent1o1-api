<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Reads the connected mail account and checks the connection works.', ActionEffect::Read)]
class ZohoMailGetAccountNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->accountId($run, $config);
        $accounts = (array) ($this->mail($run, $config, 'GET', 'accounts')['data'] ?? []);
        $mine = collect($accounts)->first(fn (mixed $account): bool => is_array($account) && (string) ($account['accountId'] ?? '') === $id) ?? [];

        return ['id' => $id, 'email' => $mine['primaryEmailAddress'] ?? null, 'name' => $mine['displayName'] ?? null, 'account_count' => count($accounts)];
    }
}
