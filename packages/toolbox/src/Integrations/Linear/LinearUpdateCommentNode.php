<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Comment', 'Changes the text of a comment.', ActionEffect::Write)]
class LinearUpdateCommentNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'comment_id' => Field::required(Field::text('Comment id', 'The "id" of a comment from List Comments or Create Comment.')),
            'body' => Field::required(Field::textarea('Comment', 'The new text. Markdown is supported.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $data = $this->graphql($run, $config, 'mutation($id: String!, $input: CommentUpdateInput!) { commentUpdate(id: $id, input: $input) { success comment { '.self::COMMENT_FIELDS.' } } }', [
            'id' => $this->requiredString($config, 'comment_id', 'The comment id'),
            'input' => ['body' => $this->requiredString($config, 'body', 'The comment')],
        ]);
        $this->assertSucceeded($data, 'commentUpdate', 'update the comment');

        return $this->shapeComment((array) data_get($data, 'commentUpdate.comment'));
    }
}
