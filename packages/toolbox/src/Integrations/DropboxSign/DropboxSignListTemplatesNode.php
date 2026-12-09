<?php

namespace Agent1o1\Toolbox\Integrations\DropboxSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Templates', 'Lists your Dropbox Sign templates with their IDs and the roles each expects, to pick the one to send.', ActionEffect::Read)]
class DropboxSignListTemplatesNode extends AbstractDropboxSignNode
{
    protected function configFields(): array
    {
        return [
            'search' => Field::text('Search', 'Words in the template’s title.'),
            'limit' => Field::integer('Most templates', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $body = $this->dropboxSignClient($run, $config)->get('/template/list', [
            'page_size' => max(1, min(100, (int) ($config['limit'] ?? 25))),
            'query' => filled($config['search'] ?? null) ? 'title:'.trim((string) $config['search']) : null,
        ]);

        $templates = array_map(fn (mixed $template): array => [
            'template_id' => $template['template_id'] ?? null,
            'title' => $template['title'] ?? null,
            'message' => $template['message'] ?? null,
            'roles' => array_values(array_filter(array_map(fn (mixed $role): ?string => $role['name'] ?? null, (array) ($template['signer_roles'] ?? [])))),
            'is_creator' => (bool) ($template['is_creator'] ?? false),
        ], (array) ($body['templates'] ?? []));

        return ['templates' => $templates, 'count' => count($templates)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'templates' => ['title' => 'Templates', 'description' => 'Each: template_id, title, message and the roles it expects.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }
}
