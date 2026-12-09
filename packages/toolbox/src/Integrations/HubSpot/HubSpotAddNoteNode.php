<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Note', 'Logs a note on a contact, company, deal or ticket.', ActionEffect::External)]
class HubSpotAddNoteNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::required(Field::select('On', ['contacts' => 'Contact', 'companies' => 'Company', 'deals' => 'Deal', 'tickets' => 'Ticket'], null, 'contacts')),
            'record_id' => Field::required(Field::text('Record id', 'The id from a previous step (a number).')),
            'text' => Field::required(Field::textarea('Note', 'Plain text or simple HTML.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $this->objectOf($config);
        $id = $this->numericId($config, 'record_id', 'The record');
        $note = $this->hubspot($run, $config, 'POST', '/crm/v3/objects/notes', [], [
            'properties' => ['hs_note_body' => $this->requiredString($config, 'text', 'The note'), 'hs_timestamp' => now()->utc()->format('Y-m-d\\TH:i:s.v\\Z')],
            'associations' => [['to' => ['id' => $id], 'types' => [['associationCategory' => 'HUBSPOT_DEFINED', 'associationTypeId' => self::OBJECTS[$object]['note']]]]],
        ]);

        return ['id' => isset($note['id']) ? (string) $note['id'] : null, 'object' => $object, 'record_id' => $id];
    }
}
