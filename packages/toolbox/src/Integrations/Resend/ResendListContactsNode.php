<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Contacts', 'Lists the contacts of an audience, newest first. As a trigger it starts the flow for each new contact.', ActionEffect::Read)]
#[Trigger('Resend: New contact', 'Starts the flow when a contact is added to an audience. Instant, with a check every few minutes.', itemsPath: 'contacts', newestFirst: true)]
class ResendListContactsNode extends AbstractResendNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'audience_id' => Field::required($this->audienceField()),
            'created_after' => Field::advanced(Field::datetime('Added after')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $since = filled($config['created_after'] ?? null) ? Carbon::parse((string) $config['created_after'])->utc() : null;
        $contacts = $this->listAll($run, $config, '/audiences/'.$this->pathPart($config, 'audience_id', 'The audience').'/contacts', [], $this->limit($config, 50));

        usort($contacts, fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        if ($since !== null) {
            $contacts = array_values(array_filter($contacts, fn (array $contact): bool => isset($contact['created_at']) && Carbon::parse($contact['created_at'])->greaterThanOrEqualTo($since)));
        }

        return ['contacts' => array_map($this->shapeContact(...), $contacts), 'count' => count($contacts)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'created_after' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 1000];
    }
}
