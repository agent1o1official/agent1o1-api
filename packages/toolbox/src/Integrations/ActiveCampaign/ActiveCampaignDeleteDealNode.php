<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Deal', 'Deletes a deal.', ActionEffect::Destructive)]
class ActiveCampaignDeleteDealNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'deal_id' => Field::required(Field::text('Deal id', null, '42')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'deal_id', 'The deal id');

        $this->ac($run, $config, 'DELETE', "/deals/{$id}");

        return ['deleted' => true, 'deal_id' => $id];
    }
}
