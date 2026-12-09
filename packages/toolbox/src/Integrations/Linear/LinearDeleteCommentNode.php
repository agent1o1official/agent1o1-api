<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Comment', 'Deletes a comment from an issue.', ActionEffect::Destructive)]
class LinearDeleteCommentNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'comment_id' => Field::required(Field::text('Comment id', 'The "id" of a comment from List Comments or Create Comment.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'comment_id', 'The comment id');

        $this->assertSucceeded($this->graphql($run, $config, 'mutation($id: String!) { commentDelete(id: $id) { success } }', ['id' => $id]), 'commentDelete', 'delete the comment');

        return ['deleted' => true, 'id' => $id];
    }
}
