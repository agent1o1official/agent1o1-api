<?php

namespace App\Nodes\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Contact', 'Gets a contact by email or id, with their custom fields.', ActionEffect::Read)]
class ActiveCampaignGetContactNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->contactId($run, $config);
        $result = (array) $this->ac($run, $config, 'GET', "/contacts/{$id}");

        return $this->shapeContact((array) ($result['contact'] ?? []), (array) ($result['fieldValues'] ?? []));
    }
}
