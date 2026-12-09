<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Bounce Counts', 'Reads how many addresses are deactivated and the bounces by type.', ActionEffect::Read)]
class PostmarkGetDeliveryStatsNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $stats = (array) $this->postmark($run, $config, 'GET', '/deliverystats');

        return ['inactive' => $stats['InactiveMails'] ?? 0, 'bounces' => array_values(array_map(fn (array $bounce): array => ['type' => $bounce['Type'] ?? $bounce['Name'] ?? null, 'name' => $bounce['Name'] ?? null, 'count' => $bounce['Count'] ?? 0], array_filter((array) ($stats['Bounces'] ?? []), 'is_array')))];
    }
}
