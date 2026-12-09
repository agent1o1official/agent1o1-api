<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Note', 'Adds a note to a contact or a deal.', ActionEffect::Write)]
class ActiveCampaignAddNoteNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'note' => Field::required(Field::textarea('Note')),
            'on' => Field::select('Add it to', ['contact' => 'A contact', 'deal' => 'A deal'], null, 'contact'),
            'contact' => Field::advanced($this->contactField()),
            'deal_id' => Field::advanced(Field::text('Deal id')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $onDeal = ($config['on'] ?? 'contact') === 'deal';
        $note = (array) data_get((array) $this->ac($run, $config, 'POST', '/notes', ['note' => [
            'note' => $this->requiredString($config, 'note', 'The note'),
            'relid' => $onDeal ? $this->numericId($config, 'deal_id', 'The deal id') : $this->contactId($run, $config),
            'reltype' => $onDeal ? 'Deal' : 'Subscriber',
        ]]), 'note', []);

        return ['id' => isset($note['id']) ? (int) $note['id'] : null, 'note' => $note['note'] ?? null, 'created_at' => $this->iso($note['cdate'] ?? null)];
    }
}
