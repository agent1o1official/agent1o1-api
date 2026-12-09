<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Domains', 'Lists the sending domains and whether each is verified.', ActionEffect::Read)]
class ResendListDomainsNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->resend($run, $config, 'GET', '/domains');
        $domains = array_map(fn (array $domain): array => ['id' => $domain['id'] ?? null, 'name' => $domain['name'] ?? null, 'status' => $domain['status'] ?? null, 'region' => $domain['region'] ?? null, 'created_at' => $domain['created_at'] ?? null], array_values(array_filter((array) ($found['data'] ?? []), 'is_array')));

        return ['domains' => $domains, 'count' => count($domains)];
    }
}
