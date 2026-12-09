<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Modules', 'Lists the modules (Leads, Deals, your own) you can create records in.', ActionEffect::Read)]
class ZohoListModulesNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $modules = array_values(array_filter((array) ($this->zoho($run, $config, 'GET', '/settings/modules')['modules'] ?? []), fn (mixed $module): bool => is_array($module) && ($module['api_supported'] ?? false) && ($module['creatable'] ?? false)));

        return ['modules' => array_map(fn (array $module): array => ['api_name' => $module['api_name'] ?? null, 'label' => $module['plural_label'] ?? null, 'custom' => ($module['generated_type'] ?? 'default') === 'custom'], $modules), 'count' => count($modules)];
    }
}
