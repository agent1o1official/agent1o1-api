<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Issue and Pull Request Comments', 'Lists the latest comments on all issues and pull requests in a repository.', ActionEffect::Read)]
#[Trigger('GitHub: New comment', 'Starts the flow when someone comments on an issue or pull request.', itemsPath: 'comments', newestFirst: true)]
class GitHubListRepoCommentsNode extends AbstractGitHubNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return ['comments' => $this->get($run, "/repos/{$repo}/issues/comments", $config, ['sort' => 'created', 'direction' => 'desc', 'per_page' => $config['per_page'] ?? 30])];
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'per_page' => 100];
    }
}
