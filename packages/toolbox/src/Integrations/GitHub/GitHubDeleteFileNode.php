<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Delete File', 'Deletes a file from a repository with a commit.', ActionEffect::Destructive)]
class GitHubDeleteFileNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'branch' => Field::dynamic('Branch', 'github.branches', 'Defaults to the default branch.', dependsOn: ['repo']),
            'path' => Field::required(Field::text('File path', null, 'docs/old.md')),
            'message' => Field::required(Field::text('Commit message', null, 'Remove old doc')),
            'sha' => Field::advanced(Field::text('File SHA', 'Found automatically. Set only to delete a specific version.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $path = $this->segment((string) $config['path']);
        $branch = trim((string) ($config['branch'] ?? '')) ?: null;
        $sha = trim((string) ($config['sha'] ?? '')) ?: null;

        if ($sha === null) {
            try {
                $sha = $this->get($run, "/repos/{$repo}/contents/{$path}", $config, ['ref' => $branch])['sha'] ?? null;
            } catch (RuntimeException $exception) {
                // A file that is not there yet is created; any other error is real.
                if (! str_contains($exception->getMessage(), 'Not Found')) {
                    throw $exception;
                }
            }
        }

        if ($sha === null) {
            throw new RuntimeException('GitHub: there is no file at that path to delete.');
        }

        $result = $this->delete($run, "/repos/{$repo}/contents/{$path}", $config, ['message' => $config['message'], 'sha' => $sha, 'branch' => $branch]);

        return ['deleted' => true, 'path' => $config['path'], 'commit_sha' => $result['commit']['sha'] ?? null];
    }
}
