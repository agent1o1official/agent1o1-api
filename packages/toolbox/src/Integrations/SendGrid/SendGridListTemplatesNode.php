<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Templates', 'Lists the dynamic email templates.', ActionEffect::Read)]
class SendGridListTemplatesNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->sendgrid($run, $config, 'GET', '/templates', query: ['generations' => 'dynamic', 'page_size' => 200]);
        $templates = array_map(fn (array $template): array => ['id' => $template['id'] ?? null, 'name' => $template['name'] ?? null, 'updated_at' => $template['updated_at'] ?? null], array_values(array_filter((array) ($found['result'] ?? $found['templates'] ?? []), 'is_array')));

        return ['templates' => $templates, 'count' => count($templates)];
    }
}
