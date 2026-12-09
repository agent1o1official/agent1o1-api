<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the comments on a record, newest first.', ActionEffect::Read)]
class AirtableListCommentsNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [
            'base_id' => Field::required($this->baseField()),
            'table' => Field::required($this->tableField()),
            'record_id' => Field::required(Field::text('Record', 'The record id (starts with rec), from a previous step.', 'recAbc123def456')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = $this->airtable($run, $config, 'GET', $this->tablePath($config).'/'.$this->recordId($config).'/comments', ['pageSize' => 100]);
        $comments = array_values(array_filter((array) ($found['comments'] ?? []), 'is_array'));

        return ['comments' => array_map(fn (array $comment): array => ['id' => $comment['id'] ?? null, 'text' => $comment['text'] ?? null, 'author' => data_get($comment, 'author.email'), 'created_at' => $comment['createdTime'] ?? null], $comments), 'count' => count($comments)];
    }
}
