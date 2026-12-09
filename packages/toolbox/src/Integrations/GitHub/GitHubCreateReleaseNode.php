<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Release', 'Publishes a release for a tag.', ActionEffect::External)]
class GitHubCreateReleaseNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'tag_name' => Field::required(Field::text('Tag', 'Made from the target below if it does not exist.', 'v1.2.0')),
            'name' => Field::text('Release title', 'Defaults to the tag.'),
            'body' => Field::textarea('Release notes', 'Markdown supported.'),
            'target' => Field::dynamic('Target branch', 'github.branches', 'Where a new tag is made. Defaults to the default branch.', dependsOn: ['repo']),
            'generate_notes' => Field::boolean('Write the notes automatically', 'GitHub lists the changes since the last release.'),
            'draft' => Field::boolean('Save as draft'),
            'prerelease' => Field::boolean('Mark as pre-release'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return $this->post($run, "/repos/{$repo}/releases", $config, [
            'tag_name' => trim((string) $config['tag_name']),
            'target_commitish' => trim((string) ($config['target'] ?? '')) ?: null,
            'name' => trim((string) ($config['name'] ?? '')) ?: null,
            'body' => trim((string) ($config['body'] ?? '')) ?: null,
            'generate_release_notes' => ($config['generate_notes'] ?? false) ? true : null,
            'draft' => ($config['draft'] ?? false) ? true : null,
            'prerelease' => ($config['prerelease'] ?? false) ? true : null,
        ]);
    }
}
