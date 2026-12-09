<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Remove Contacts from List', 'Takes contacts off a static list. They stay in HubSpot.', ActionEffect::Write, type: 'hubspot_remove_contacts_from_list')]
class HubSpotRemoveFromListNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required(Field::text('List id', 'The number in the list\'s address. Only static lists can be changed.')),
            'contact_ids' => Field::required(Field::list('Contacts', 'One contact id per row.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->numericId($config, 'list_id', 'The list');
        $ids = $config['contact_ids'] ?? [];
        $ids = array_values(array_unique(array_map(fn (mixed $id): string => $this->numericId(['id' => $id], 'id', 'A contact'), array_filter(is_array($ids) ? $ids : preg_split('/[\\s,]+/', (string) $ids), fn (mixed $id): bool => trim((string) $id) !== ''))));

        if ($ids === [] || count($ids) > 100000) {
            throw new InvalidArgumentException('Give at least one contact id.');
        }

        foreach (array_chunk($ids, 100) as $chunk) {
            $this->hubspot($run, $config, 'PUT', "/crm/v3/lists/{$list}/memberships/remove", [], $chunk);
        }

        return ['removed' => count($ids), 'list_id' => $list];
    }
}
