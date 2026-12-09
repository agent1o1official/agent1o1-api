<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Label', 'Removes one label from an issue or pull request.', ActionEffect::Write)]
class GitHubRemoveLabelNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'issue_number' => Field::required(Field::dynamic('Issue or pull request', 'github.issues', dependsOn: ['repo'], type: 'integer')),
            'label' => Field::required(Field::dynamic('Label', 'github.labels', dependsOn: ['repo'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        $this->delete($run, "/repos/{$repo}/issues/{$config['issue_number']}/labels/".rawurlencode((string) $config['label']), $config);

        return ['removed' => true, 'label' => $config['label']];
    }
}
