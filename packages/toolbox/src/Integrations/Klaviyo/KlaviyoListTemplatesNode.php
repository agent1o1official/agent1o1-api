<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Email Templates', 'Lists the account\'s email templates.', ActionEffect::Read)]
class KlaviyoListTemplatesNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        [$templates] = $this->listAll($run, $config, '/templates', [], 1000, 10);

        return ['templates' => array_map(fn (array $template): array => ['id' => $template['id'] ?? null, 'name' => data_get($template, 'attributes.name'), 'editor_type' => data_get($template, 'attributes.editor_type'), 'updated_at' => data_get($template, 'attributes.updated')], $templates), 'count' => count($templates)];
    }
}
