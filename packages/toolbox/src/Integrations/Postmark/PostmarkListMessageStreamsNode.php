<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Message Streams', 'Lists the server\'s message streams (transactional, broadcast, inbound).', ActionEffect::Read)]
class PostmarkListMessageStreamsNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->postmark($run, $config, 'GET', '/message-streams');
        $streams = array_map(fn (array $stream): array => ['id' => $stream['ID'] ?? null, 'name' => $stream['Name'] ?? null, 'type' => $stream['MessageStreamType'] ?? null, 'archived' => $stream['ArchivedAt'] ?? null], array_values(array_filter((array) ($found['MessageStreams'] ?? []), 'is_array')));

        return ['streams' => $streams, 'count' => count($streams)];
    }
}
