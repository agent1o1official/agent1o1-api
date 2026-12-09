<?php

namespace App\Nodes\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Contact Notes', 'Lists the notes on a contact.', ActionEffect::Read)]
class ActiveCampaignListContactNotesNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $contact = $this->contactId($run, $config);
        $notes = array_values(array_filter((array) data_get((array) $this->ac($run, $config, 'GET', "/contacts/{$contact}/notes"), 'notes', []), 'is_array'));

        return ['notes' => array_map(fn (array $note): array => ['id' => (int) $note['id'], 'note' => $note['note'] ?? null, 'created_at' => $this->iso($note['cdate'] ?? null)], $notes), 'count' => count($notes)];
    }
}
