<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Member Notes', 'Lists the notes on a person\'s profile.', ActionEffect::Read)]
class MailchimpListNotesNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $notes = array_values(array_filter((array) data_get((array) $this->mailchimp($run, $config, 'GET', $this->memberPath($config).'/notes', query: ['count' => 1000]), 'notes', []), 'is_array'));

        return ['notes' => array_map(fn (array $note): array => ['id' => $note['id'] ?? null, 'note' => $note['note'] ?? null, 'created_at' => $note['created_at'] ?? null, 'created_by' => $note['created_by'] ?? null], $notes), 'count' => count($notes)];
    }
}
