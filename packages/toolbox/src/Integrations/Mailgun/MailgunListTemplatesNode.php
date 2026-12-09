<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Templates', 'Lists the email templates stored for the domain.', ActionEffect::Read)]
class MailgunListTemplatesNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 100, 1, 1000),
            'domain' => Field::advanced(Field::text('Domain', 'Another domain of the account. Empty uses the connection\'s.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $domain = $this->domain($run, $config);
        $templates = $this->listAll($run, $config, "/v3/{$domain}/templates", [], $this->limit($config, 100), 100);

        return ['templates' => array_map(fn (array $template): array => ['name' => $template['name'] ?? null, 'description' => $template['description'] ?? null, 'created_at' => $template['createdAt'] ?? null], $templates), 'count' => count($templates)];
    }
}
