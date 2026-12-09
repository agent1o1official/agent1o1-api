<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Comment', 'Adds a comment to an issue. On a Service Management issue it can be internal (not shown to the customer).', ActionEffect::External)]
class JiraAddCommentNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'body' => Field::required(Field::textarea('Comment', 'Markdown is supported.')),
            'internal' => Field::boolean('Internal note', 'Service Management only: hide it from the customer.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comment = $this->request($run, $config, 'POST', '/issue/'.rawurlencode($this->issueKey($config)).'/comment', [], array_filter([
            'body' => JiraAdf::fromMarkdown($this->requiredString($config, 'body', 'The comment')),
            'properties' => ($config['internal'] ?? false) === true ? [['key' => 'sd.public.comment', 'value' => ['internal' => true]]] : null,
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeComment($comment);
    }
}
