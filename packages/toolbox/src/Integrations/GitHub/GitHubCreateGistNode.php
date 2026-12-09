<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Gist', 'Creates a gist with one file.', ActionEffect::Write)]
class GitHubCreateGistNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'filename' => Field::required(Field::text('File name', null, 'notes.md')),
            'content' => Field::required(Field::textarea('File content')),
            'description' => Field::text('Description'),
            'public' => Field::boolean('Public', 'Anyone can find a public gist. A secret one is reachable only by its link.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $gist = $this->post($run, '/gists', $config, [
            'description' => trim((string) ($config['description'] ?? '')) ?: null,
            'public' => (bool) ($config['public'] ?? false),
            'files' => [trim((string) $config['filename']) => ['content' => (string) $config['content']]],
        ]);

        return ['id' => $gist['id'] ?? null, 'url' => $gist['html_url'] ?? null];
    }
}
