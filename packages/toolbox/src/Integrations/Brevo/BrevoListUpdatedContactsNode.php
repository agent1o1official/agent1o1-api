<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

/**
 * "Contact updated". Reads the contacts Brevo says changed since a look-back
 * (`modifiedSince`); the time of the change is part of the item's id, so every
 * edit of a person is its own event. A new contact appears here too.
 */
#[Node('List Updated Contacts', 'Lists the contacts changed lately, most recent first. As a trigger it starts the flow whenever a contact is edited (or added).', ActionEffect::Read)]
#[Trigger('Brevo: Contact updated', 'Starts the flow when a contact is edited in Brevo. Checks every few minutes.', itemsPath: 'contacts', newestFirst: true)]
class BrevoListUpdatedContactsNode extends AbstractBrevoNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            'list_id' => Field::advanced($this->listField('Only on list')),
            'changed_within_minutes' => Field::advanced(Field::integer('Look back (minutes)', 'Only changes this recent.', 1440, 1, 43200)),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $contacts = $this->listAll($run, $config, is_numeric($config['list_id'] ?? null) ? '/contacts/lists/'.(int) $config['list_id'].'/contacts' : '/contacts', 'contacts', [
            'modifiedSince' => Carbon::now()->subMinutes((int) ($config['changed_within_minutes'] ?? 1440))->utc()->toIso8601String(),
            'sort' => 'desc',
        ], $this->limit($config, 25));

        return ['contacts' => array_map($this->shapeContact(...), $contacts), 'count' => count($contacts)];
    }

    public function triggerItemId(array $item): string
    {
        return ($item['id'] ?? '').':'.($item['modified_at'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'changed_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'limit' => 1000];
    }
}
