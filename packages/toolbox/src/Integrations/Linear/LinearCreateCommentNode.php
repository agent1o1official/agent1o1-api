<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Comment', 'Adds a comment to an issue, or a reply to a comment.', ActionEffect::External)]
class LinearCreateCommentNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'issue' => Field::required(Field::text('Issue', 'The identifier, e.g. ENG-123, or the issue id.', 'ENG-123')),
            'body' => Field::required(Field::textarea('Comment', 'Markdown is supported.')),
            'parent_comment' => Field::advanced(Field::text('Reply to comment', 'The "id" of a comment to reply to.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $input = array_filter([
            'issueId' => $this->issueId($run, $config, $config['issue'] ?? null),
            'body' => $this->requiredString($config, 'body', 'The comment'),
            'parentId' => filled($config['parent_comment'] ?? null) ? (string) $config['parent_comment'] : null,
        ], fn (mixed $value): bool => $value !== null);

        $data = $this->graphql($run, $config, 'mutation($input: CommentCreateInput!) { commentCreate(input: $input) { success comment { '.self::COMMENT_FIELDS.' } } }', ['input' => $input]);
        $this->assertSucceeded($data, 'commentCreate', 'add the comment');

        return $this->shapeComment((array) data_get($data, 'commentCreate.comment'));
    }
}
