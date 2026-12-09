<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCliq;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Channels', 'Lists the channels you can see, and checks the connection works.', ActionEffect::Read)]
class ZohoCliqListChannelsNode extends AbstractZohoCliqNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channels = (array) ($this->cliq($run, $config, 'GET', '/channels', ['limit' => $this->limit($config, 50)])['channels'] ?? []);

        return ['channels' => array_map(fn (array $channel): array => ['id' => isset($channel['channel_id']) ? (string) $channel['channel_id'] : null, 'name' => $channel['name'] ?? null, 'unique_name' => $channel['unique_name'] ?? null, 'description' => $channel['description'] ?? null, 'chat_id' => $channel['chat_id'] ?? null, 'members' => $channel['participant_count'] ?? null], array_values(array_filter($channels, 'is_array'))), 'count' => count($channels)];
    }
}
