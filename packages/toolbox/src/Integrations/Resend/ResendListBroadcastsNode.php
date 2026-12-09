<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Broadcasts', 'Lists the broadcasts with their status.', ActionEffect::Read)]
class ResendListBroadcastsNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->resend($run, $config, 'GET', '/broadcasts');
        $broadcasts = array_map(fn (array $broadcast): array => ['id' => $broadcast['id'] ?? null, 'name' => $broadcast['name'] ?? null, 'audience_id' => $broadcast['audience_id'] ?? null, 'status' => $broadcast['status'] ?? null, 'created_at' => $broadcast['created_at'] ?? null, 'scheduled_at' => $broadcast['scheduled_at'] ?? null, 'sent_at' => $broadcast['sent_at'] ?? null], array_values(array_filter((array) ($found['data'] ?? []), 'is_array')));

        return ['broadcasts' => $broadcasts, 'count' => count($broadcasts)];
    }
}
