<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Branches', 'Lists a repository’s branches.', ActionEffect::Read)]
#[Trigger('GitHub: New branch', 'Starts the flow when a branch is created.', itemsPath: 'branches', pollMinutes: 15)]
class GitHubListBranchesNode extends AbstractGitHubNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'protected_only' => Field::boolean('Only protected branches'),
            'per_page' => Field::advanced(Field::integer('Results per page', default: 30, minimum: 1, maximum: 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return ['branches' => $this->get($run, "/repos/{$repo}/branches", $config, [
            'protected' => ($config['protected_only'] ?? false) ? 'true' : null,
            'per_page' => $config['per_page'] ?? 30,
        ])];
    }

    /**
     * The item's stable id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['name'] ?? '');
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
