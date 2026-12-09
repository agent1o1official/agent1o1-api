<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Custom Fields', 'Lists the contact custom fields with their ids, to use in "custom fields".', ActionEffect::Read)]
class ActiveCampaignListCustomFieldsNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->listAll($run, $config, '/fields', 'fields', [], 1000);

        return ['custom_fields' => array_map(fn (array $field): array => ['id' => (int) $field['id'], 'title' => $field['title'] ?? null, 'type' => $field['type'] ?? null, 'required' => (string) ($field['isrequired'] ?? '0') === '1'], $fields), 'count' => count($fields)];
    }
}
