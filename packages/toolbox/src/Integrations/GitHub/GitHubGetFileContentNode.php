<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get File Content', 'Reads a text file from a repository.', ActionEffect::Read)]
class GitHubGetFileContentNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'branch' => Field::dynamic('Branch', 'github.branches', 'Defaults to the default branch.', dependsOn: ['repo']),
            'path' => Field::required(Field::text('File path', null, 'docs/README.md')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $file = $this->get($run, "/repos/{$repo}/contents/".$this->segment((string) $config['path']), $config, ['ref' => trim((string) ($config['branch'] ?? '')) ?: null]);

        // A folder comes back as a list of entries, which has no type.
        if (($file['type'] ?? null) !== 'file') {
            throw new RuntimeException('GitHub: that path is a folder, not a file.');
        }

        if (($file['size'] ?? 0) > 0 && ($file['content'] ?? '') === '') {
            throw new RuntimeException('GitHub: the file is over 1 MB, which the contents API does not return.');
        }

        return [
            'path' => $file['path'] ?? $config['path'],
            'sha' => $file['sha'] ?? null,
            'size' => $file['size'] ?? 0,
            'content' => (string) base64_decode(str_replace("\n", '', (string) ($file['content'] ?? '')), false),
            'url' => $file['html_url'] ?? null,
            'download_url' => $file['download_url'] ?? null,
        ];
    }
}
