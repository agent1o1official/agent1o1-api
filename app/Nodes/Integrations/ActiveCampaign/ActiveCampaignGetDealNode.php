<?php

namespace App\Nodes\Integrations\ActiveCampaign;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Deal', 'Gets a deal by its id.', ActionEffect::Read)]
class ActiveCampaignGetDealNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'deal_id' => Field::required(Field::text('Deal id', null, '42')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeDeal((array) data_get((array) $this->ac($run, $config, 'GET', '/deals/'.$this->numericId($config, 'deal_id', 'The deal id')), 'deal', []));
    }
}
