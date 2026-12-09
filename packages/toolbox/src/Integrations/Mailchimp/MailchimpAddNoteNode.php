<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add Note to Member', 'Adds a note to a person\'s profile.', ActionEffect::Write)]
class MailchimpAddNoteNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'note' => Field::required(Field::textarea('Note', 'Up to 1000 characters.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $note = $this->requiredString($config, 'note', 'The note');

        if (mb_strlen($note) > 1000) {
            throw new InvalidArgumentException('A note is at most 1000 characters.');
        }

        $created = (array) $this->mailchimp($run, $config, 'POST', $this->memberPath($config).'/notes', ['note' => $note]);

        return ['id' => $created['id'] ?? null, 'note' => $created['note'] ?? $note, 'created_at' => $created['created_at'] ?? null, 'created_by' => $created['created_by'] ?? null];
    }
}
