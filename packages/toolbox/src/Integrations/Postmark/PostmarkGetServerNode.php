<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Server', 'Reads the server the token belongs to: its name, inbound address and tracking settings. Checks the token works.', ActionEffect::Read)]
class PostmarkGetServerNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $server = (array) $this->postmark($run, $config, 'GET', '/server');

        return ['id' => $server['ID'] ?? null, 'name' => $server['Name'] ?? null, 'inbound_address' => $server['InboundAddress'] ?? null, 'inbound_hook_url' => $server['InboundHookUrl'] ?? null, 'track_opens' => $server['TrackOpens'] ?? null, 'track_links' => $server['TrackLinks'] ?? null, 'delivery_type' => $server['DeliveryType'] ?? null];
    }
}
