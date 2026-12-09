<?php

namespace App\Nodes\Integrations\GitHub;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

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

    public function execute(Run $run, array $config, array $context): array
    {
        $repo = $this->repo($config);

        return $this->patch($run, "/repos/{$repo}/issues/comments/{$config['comment_id']}", $config, ['body' => $config['body']]);
    }
}
