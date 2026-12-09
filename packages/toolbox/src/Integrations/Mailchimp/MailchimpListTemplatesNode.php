<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Templates', 'Lists the account\'s email templates.', ActionEffect::Read)]
class MailchimpListTemplatesNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $templates = $this->listAll($run, $config, '/templates', 'templates', ['type' => 'user'], $this->limit($config, 50));

        return ['templates' => array_map(fn (array $template): array => ['id' => $template['id'] ?? null, 'name' => $template['name'] ?? null, 'type' => $template['type'] ?? null, 'category' => $template['category'] ?? null, 'created_at' => $template['date_created'] ?? null], $templates), 'count' => count($templates)];
    }
}
