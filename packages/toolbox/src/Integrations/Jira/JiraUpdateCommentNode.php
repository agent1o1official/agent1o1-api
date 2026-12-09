<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Comment', 'Changes the text of a comment.', ActionEffect::Write)]
class JiraUpdateCommentNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'comment_id' => Field::required(Field::text('Comment id', 'The "id" of a comment from List Comments or Add Comment.')),
            'body' => Field::required(Field::textarea('Comment', 'The new text. Markdown is supported.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comment = $this->request($run, $config, 'PUT', '/issue/'.rawurlencode($this->issueKey($config)).'/comment/'.rawurlencode($this->requiredString($config, 'comment_id', 'The comment id')), [], ['body' => JiraAdf::fromMarkdown($this->requiredString($config, 'body', 'The comment'))]);

        return $this->shapeComment($comment);
    }
}
