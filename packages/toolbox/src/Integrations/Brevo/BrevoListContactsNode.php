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

#[Node('List Contacts', 'Lists contacts, newest first, optionally of a list or changed since a time. As a trigger it starts the flow for each new contact.', ActionEffect::Read)]
#[Trigger('Brevo: New contact', 'Starts the flow when a contact is added in Brevo. Checks every few minutes.', itemsPath: 'contacts', newestFirst: true)]
class BrevoListContactsNode extends AbstractBrevoNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'list_id' => Field::advanced($this->listField('Only on list')),
            'modified_after' => Field::advanced(Field::datetime('Changed after')),
            'created_after' => Field::advanced(Field::datetime('Created after')),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $since = filled($config['created_after'] ?? null) ? Carbon::parse((string) $config['created_after'])->utc() : null;
        $contacts = $this->listAll($run, $config, is_numeric($config['list_id'] ?? null) ? '/contacts/lists/'.(int) $config['list_id'].'/contacts' : '/contacts', 'contacts', [
            'modifiedSince' => filled($config['modified_after'] ?? null) ? Carbon::parse((string) $config['modified_after'])->utc()->toIso8601String() : null,
            'sort' => 'desc',
        ], $this->limit($config, 50, 10000));

        // Brevo can't filter by creation time: the newest-first order lets a page be cut where it gets old.
        if ($since !== null) {
            $contacts = array_values(array_filter($contacts, fn (array $contact): bool => isset($contact['createdAt']) && Carbon::parse($contact['createdAt'])->greaterThanOrEqualTo($since)));
        }

        return ['contacts' => array_map($this->shapeContact(...), $contacts), 'count' => count($contacts)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    /**
     * Those created in the look-back window.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'created_after' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 500];
    }
}
