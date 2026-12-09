<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Email Templates', 'Lists the account\'s email templates.', ActionEffect::Read)]
class KitListEmailTemplatesNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $templates = $this->listAll($run, $config, '/email_templates', 'email_templates', [], 1000);

        return ['templates' => array_map(fn (array $template): array => ['id' => $template['id'] ?? null, 'name' => $template['name'] ?? null, 'is_default' => $template['is_default'] ?? false], $templates), 'count' => count($templates)];
    }
}
