<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Templates', 'Lists the email templates and layouts with their ids and aliases.', ActionEffect::Read)]
class PostmarkListTemplatesNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $templates = $this->listAll($run, $config, '/templates', 'Templates', [], $this->limit($config, 100), 100);

        return ['templates' => array_map(fn (array $template): array => ['id' => $template['TemplateId'] ?? null, 'name' => $template['Name'] ?? null, 'alias' => $template['Alias'] ?? null, 'type' => $template['TemplateType'] ?? null, 'active' => $template['Active'] ?? null], $templates), 'count' => count($templates)];
    }
}
