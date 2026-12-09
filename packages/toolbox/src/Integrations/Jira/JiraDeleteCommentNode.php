<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Comment', 'Deletes a comment from an issue.', ActionEffect::Destructive)]
class JiraDeleteCommentNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'comment_id' => Field::required(Field::text('Comment id', 'The "id" of a comment from List Comments or Add Comment.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'comment_id', 'The comment id');

        $this->request($run, $config, 'DELETE', '/issue/'.rawurlencode($this->issueKey($config)).'/comment/'.rawurlencode($id));

        return ['deleted' => true, 'id' => $id];
    }
}
