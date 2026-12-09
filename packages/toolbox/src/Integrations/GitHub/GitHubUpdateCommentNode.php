<?php

namespace Agent1o1\Toolbox\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Comment', 'Edits a comment.', ActionEffect::Write)]
class GitHubUpdateCommentNode extends AbstractGitHubNode
{
    protected function configFields(): array
    {
        return [
            'repo' => Field::required(Field::dynamic('Repository', 'github.repos', 'In owner/name form.', 'acme/widgets')),
            'comment_id' => Field::required(Field::integer('Comment ID', 'The "id" of the comment, from List Issue Comments.', null, 1)),
            'body' => Field::required(Field::textarea('New text', 'Markdown supported.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return $this->patch($run, "/repos/{$repo}/issues/comments/{$config['comment_id']}", $config, ['body' => $config['body']]);
    }
}
