<?php

namespace App\Nodes\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Email Templates', 'Lists the transactional email templates.', ActionEffect::Read)]
class BrevoListTemplatesNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $templates = $this->listAll($run, $config, '/smtp/templates', 'templates', ['templateStatus' => 'true'], 1000, 100);

        return ['templates' => array_map(fn (array $template): array => ['id' => $template['id'] ?? null, 'name' => $template['name'] ?? null, 'subject' => $template['subject'] ?? null, 'active' => $template['isActive'] ?? null], $templates), 'count' => count($templates)];
    }
}
