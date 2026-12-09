<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Comment', 'Comments on a record.', ActionEffect::External)]
class AirtableAddCommentNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [
            'base_id' => Field::required($this->baseField()),
            'table' => Field::required($this->tableField()),
            'record_id' => Field::required(Field::text('Record', 'The record id (starts with rec), from a previous step.', 'recAbc123def456')),
            'text' => Field::required(Field::textarea('Comment', 'Use @[usrId] to mention someone.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->recordId($config);
        $comment = $this->airtable($run, $config, 'POST', $this->tablePath($config)."/{$id}/comments", [], ['text' => $this->requiredText($config, 'text', 'The comment')]);

        return ['id' => $comment['id'] ?? null, 'record_id' => $id, 'text' => $comment['text'] ?? null, 'author' => data_get($comment, 'author.email'), 'created_at' => $comment['createdTime'] ?? null];
    }
}
