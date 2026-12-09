<?php

namespace App\Nodes\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Domains', 'Lists the account\'s sending domains and their state.', ActionEffect::Read)]
class MailgunListDomainsNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $found = (array) $this->mailgun($run, $config, 'GET', '/v4/domains', query: ['limit' => 1000]);
        $domains = array_map(fn (array $domain): array => ['name' => $domain['name'] ?? null, 'state' => $domain['state'] ?? null, 'type' => $domain['type'] ?? null, 'disabled' => (bool) data_get($domain, 'is_disabled', false), 'created_at' => $domain['created_at'] ?? null], array_values(array_filter((array) ($found['items'] ?? []), 'is_array')));

        return ['domains' => $domains, 'count' => count($domains)];
    }
}
