<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the comments on an issue, oldest first.', ActionEffect::Read)]
class LinearListCommentsNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'issue' => Field::required(Field::text('Issue', 'The identifier, e.g. ENG-123, or the issue id.', 'ENG-123')),
            'limit' => Field::integer('Max results', null, 25, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comments = $this->listAll(
            $run,
            $config,
            'query($id: String!, $first: Int, $after: String) { issue(id: $id) { comments(first: $first, after: $after) { nodes { '.self::COMMENT_FIELDS.' } pageInfo { hasNextPage endCursor } } } }',
            ['id' => $this->requiredString($config, 'issue', 'The issue')],
            'issue.comments',
            $this->limit($config, 25),
        );

        return ['comments' => array_map($this->shapeComment(...), $comments), 'count' => count($comments)];
    }
}
