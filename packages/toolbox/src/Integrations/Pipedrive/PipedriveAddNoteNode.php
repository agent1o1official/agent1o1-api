<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Arr;
use InvalidArgumentException;

#[Node('Add Note', 'Adds a note to a deal, person, organization or lead.', ActionEffect::External)]
class PipedriveAddNoteNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'content' => Field::required(Field::textarea('Note', 'Plain text or simple HTML.')),
            'deal_id' => Field::text('Deal id', 'A number. Give one of deal, person, organization or lead.'),
            'person_id' => Field::advanced(Field::text('Person id', 'A number.')),
            'org_id' => Field::advanced(Field::text('Organization id', 'A number.')),
            'lead_id' => Field::advanced(Field::text('Lead id', 'A UUID.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $body = [
            'content' => $this->requiredString($config, 'content', 'The note'),
            'deal_id' => $this->optionalId($config, 'deal_id', 'The deal'),
            'person_id' => $this->optionalId($config, 'person_id', 'The person'),
            'org_id' => $this->optionalId($config, 'org_id', 'The organization'),
            'lead_id' => filled($config['lead_id'] ?? null) ? $this->leadId($config, 'lead_id') : null,
        ];

        if (count(array_filter(Arr::except($body, 'content'), fn (mixed $value): bool => $value !== null)) !== 1) {
            throw new InvalidArgumentException('Give exactly one of deal, person, organization or lead to put the note on.');
        }

        $note = (array) ($this->pipedrive($run, $config, 'POST', '/notes', [], $body)['data'] ?? []);

        return ['id' => $note['id'] ?? null, 'content' => $note['content'] ?? null, 'created_at' => $note['add_time'] ?? null];
    }
}
