<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Deals', 'Lists deals, newest first, optionally of a pipeline, stage or status. As a trigger it starts the flow for each new deal.', ActionEffect::Read)]
#[Trigger('ActiveCampaign: New deal', 'Starts the flow when a deal is created in ActiveCampaign.', itemsPath: 'deals', newestFirst: true)]
class ActiveCampaignListDealsNode extends AbstractActiveCampaignNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'pipeline_id' => Field::dynamic('Pipeline', 'activecampaign.pipelines', 'Pick a pipeline.', 'Sales', type: 'integer'),
            'status' => Field::select('Status', ['any' => 'Any', 'open' => 'Open', 'won' => 'Won', 'lost' => 'Lost'], null, 'any'),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = ['open' => 0, 'won' => 1, 'lost' => 2][(string) ($config['status'] ?? 'any')] ?? null;
        $deals = $this->listAll($run, $config, '/deals', 'deals', [
            'filters[group]' => is_numeric($config['pipeline_id'] ?? null) ? (int) $config['pipeline_id'] : null,
            'filters[status]' => $status,
            'orders[cdate]' => 'DESC',
        ], $this->limit($config, 50, 10000));

        return ['deals' => array_map($this->shapeDeal(...), $deals), 'count' => count($deals)];
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 200];
    }
}
