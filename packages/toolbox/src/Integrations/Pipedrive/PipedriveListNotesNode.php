<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Notes', 'Lists the notes on a deal, person, organization or lead, newest first.', ActionEffect::Read)]
class PipedriveListNotesNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'deal_id' => Field::text('Deal id', 'A number. Give one of deal, person or organization.'),
            'person_id' => Field::advanced(Field::text('Person id', 'A number.')),
            'org_id' => Field::advanced(Field::text('Organization id', 'A number.')),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $notes = $this->listAll($run, $config, '/notes', ['deal_id' => $this->optionalId($config, 'deal_id', 'The deal'), 'person_id' => $this->optionalId($config, 'person_id', 'The person'), 'org_id' => $this->optionalId($config, 'org_id', 'The organization'), 'sort' => 'add_time DESC'], $this->limit($config, 50, 500));

        return ['notes' => array_map(fn (array $note): array => ['id' => $note['id'] ?? null, 'content' => $note['content'] ?? null, 'created_at' => $note['add_time'] ?? null, 'author' => data_get($note, 'user.name')], $notes), 'count' => count($notes)];
    }
}
