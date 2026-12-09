<?php

namespace App\Nodes\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Me', 'Reads the connected Zoho CRM user. Checks the connection works.', ActionEffect::Read)]
class ZohoGetMeNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $user = (array) ((($this->zoho($run, $config, 'GET', '/users', ['type' => 'CurrentUser'])['users'] ?? [])[0]) ?? []);

        return ['id' => isset($user['id']) ? (string) $user['id'] : null, 'name' => $user['full_name'] ?? null, 'email' => $user['email'] ?? null, 'role' => data_get($user, 'role.name'), 'profile' => data_get($user, 'profile.name')];
    }
}
