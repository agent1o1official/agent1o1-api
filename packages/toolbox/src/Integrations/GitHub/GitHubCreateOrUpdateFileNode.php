<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Create or Update File', 'Commits a text file to a repository: makes it, or replaces it if it exists.', ActionEffect::Write)]
class GitHubCreateOrUpdateFileNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'branch' => Field::dynamic('Branch', 'github.branches', 'Defaults to the default branch.', dependsOn: ['repo']),
            'path' => Field::required(Field::text('File path', null, 'docs/README.md')),
            'content' => Field::required(Field::textarea('File content', 'The text the file holds.')),
            'message' => Field::required(Field::text('Commit message', null, 'Update README')),
            'sha' => Field::advanced(Field::text('File SHA', 'Found automatically. Set only to update a specific version.')),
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

        $result = $this->put($run, "/repos/{$repo}/contents/{$path}", $config, [
            'message' => $config['message'],
            'content' => base64_encode((string) $config['content']),
            'branch' => $branch,
            'sha' => $sha,
        ]);

        return [
            'path' => $result['content']['path'] ?? $config['path'],
            'sha' => $result['content']['sha'] ?? null,
            'url' => $result['content']['html_url'] ?? null,
            'commit_sha' => $result['commit']['sha'] ?? null,
            'commit_url' => $result['commit']['html_url'] ?? null,
            'created' => $sha === null,
        ];
    }
}
