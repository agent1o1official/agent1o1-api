<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Broadcast Stats', 'Gets how a sent broadcast did: recipients, opens, clicks and unsubscribes.', ActionEffect::Read)]
class KitGetBroadcastStatsNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'broadcast_id' => Field::required(Field::text('Broadcast id', null, '123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'broadcast_id', 'The broadcast id');
        $stats = (array) data_get((array) $this->kit($run, $config, 'GET', "/broadcasts/{$id}/stats"), 'broadcast.stats', []);

        return ['broadcast_id' => $id, 'recipients' => $stats['recipients'] ?? null, 'open_rate' => $stats['open_rate'] ?? null, 'click_rate' => $stats['click_rate'] ?? null, 'unsubscribes' => $stats['unsubscribes'] ?? null, 'total_clicks' => $stats['total_clicks'] ?? null, 'emails_opened' => $stats['emails_opened'] ?? null];
    }
}
