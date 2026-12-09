<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Deal', 'Gets a deal by its id.', ActionEffect::Read)]
class ActiveCampaignGetDealNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'deal_id' => Field::required(Field::text('Deal id', null, '42')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeDeal((array) data_get((array) $this->ac($run, $config, 'GET', '/deals/'.$this->numericId($config, 'deal_id', 'The deal id')), 'deal', []));
    }
}
