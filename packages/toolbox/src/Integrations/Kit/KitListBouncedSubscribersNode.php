<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

/**
 * Subscribers in the "bounced" state, newest change first, since a look-back.
 * The change time is part of the item's id, so a person who resubscribes and
 * leaves again is a new event.
 */
#[Node('List Bounced Subscribers', 'Lists the subscribers whose address bounced lately, newest first. As a trigger it starts the flow for each bounce.', ActionEffect::Read)]
#[Trigger('Kit: Subscriber bounced', 'Starts the flow when a Kit email to someone bounces.', itemsPath: 'subscribers', newestFirst: true)]
class KitListBouncedSubscribersNode extends AbstractKitNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            'changed_within_minutes' => Field::advanced(Field::integer('Look back (minutes)', 'Only changes this recent.', 1440, 1, 43200)),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $subscribers = $this->listAll($run, $config, '/subscribers', 'subscribers', [
            'status' => 'bounced',
            'updated_after' => Carbon::now()->subMinutes((int) ($config['changed_within_minutes'] ?? 1440))->utc()->toIso8601String(),
            'sort_field' => 'updated_at',
            'sort_order' => 'desc',
        ], $this->limit($config, 25));

        return ['subscribers' => array_map($this->shapeSubscriber(...), $subscribers), 'count' => count($subscribers)];
    }

    public function triggerItemId(array $item): string
    {
        return ($item['id'] ?? '').':'.($item['updated_at'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'changed_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'limit' => 1000];
    }
}
