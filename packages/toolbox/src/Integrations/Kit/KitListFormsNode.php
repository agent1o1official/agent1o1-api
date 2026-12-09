<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Forms', 'Lists the account\'s forms and landing pages.', ActionEffect::Read)]
class KitListFormsNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'type' => Field::select('Kind', ['all' => 'All', 'embed' => 'Embedded forms', 'hosted' => 'Landing pages'], null, 'all'),
            'status' => Field::select('Status', ['active' => 'Active', 'archived' => 'Archived', 'trashed' => 'Trashed', 'all' => 'All'], null, 'active'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $type = (string) ($config['type'] ?? 'all');
        $forms = $this->listAll($run, $config, '/forms', 'forms', ['type' => $type !== 'all' && $type !== '' ? $type : null, 'status' => $config['status'] ?? 'active'], 1000);

        return ['forms' => array_map(fn (array $form): array => ['id' => $form['id'] ?? null, 'name' => $form['name'] ?? null, 'type' => $form['type'] ?? null, 'format' => $form['format'] ?? null, 'embed_url' => $form['embed_url'] ?? null, 'archived' => $form['archived'] ?? false, 'created_at' => $form['created_at'] ?? null], $forms), 'count' => count($forms)];
    }
}
