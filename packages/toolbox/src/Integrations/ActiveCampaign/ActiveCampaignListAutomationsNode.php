<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Automations', 'Lists the account\'s automations.', ActionEffect::Read)]
class ActiveCampaignListAutomationsNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['any' => 'Any', 'active' => 'Active', 'inactive' => 'Inactive'], null, 'any'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = (string) ($config['status'] ?? 'any');
        $automations = $this->listAll($run, $config, '/automations', 'automations', [], 1000);

        if ($status !== 'any' && $status !== '') {
            $automations = array_values(array_filter($automations, fn (array $automation): bool => (string) ($automation['status'] ?? '') === ($status === 'active' ? '1' : '2')));
        }

        return ['automations' => array_map(fn (array $automation): array => ['id' => (int) $automation['id'], 'name' => $automation['name'] ?? null, 'active' => (string) ($automation['status'] ?? '') === '1', 'entered' => isset($automation['entered']) ? (int) $automation['entered'] : null, 'exited' => isset($automation['exited']) ? (int) $automation['exited'] : null, 'created_at' => $this->iso($automation['cdate'] ?? null)], $automations), 'count' => count($automations)];
    }
}
