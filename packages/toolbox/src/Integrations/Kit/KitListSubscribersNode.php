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

#[Node('List Subscribers', 'Lists subscribers, newest first, optionally by state or created or changed since a time. As a trigger it starts the flow for each new subscriber.', ActionEffect::Read)]
#[Trigger('Kit: New subscriber', 'Starts the flow when someone subscribes in Kit. Choose "Active" to wait until they have confirmed.', itemsPath: 'subscribers', newestFirst: true)]
class KitListSubscribersNode extends AbstractKitNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'status' => Field::select('State', ['all' => 'Any', 'active' => 'Active', 'inactive' => 'Waiting to confirm', 'bounced' => 'Bounced', 'complained' => 'Complained', 'cancelled' => 'Unsubscribed'], null, 'all'),
            'created_after' => Field::advanced(Field::datetime('Created after')),
            'updated_after' => Field::advanced(Field::datetime('Changed after')),
            'email' => Field::advanced(Field::text('Email is', 'Only the subscriber with this email.')),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = (string) ($config['status'] ?? 'all');
        $subscribers = $this->listAll($run, $config, '/subscribers', 'subscribers', [
            'status' => $status !== 'all' && $status !== '' ? $status : null,
            'created_after' => filled($config['created_after'] ?? null) ? Carbon::parse((string) $config['created_after'])->utc()->toIso8601String() : null,
            'updated_after' => filled($config['updated_after'] ?? null) ? Carbon::parse((string) $config['updated_after'])->utc()->toIso8601String() : null,
            'email_address' => filled($config['email'] ?? null) ? $this->email($config) : null,
            'sort_field' => 'created_at',
            'sort_order' => 'desc',
        ], $this->limit($config, 50, 10000));

        return ['subscribers' => array_map($this->shapeSubscriber(...), $subscribers), 'count' => count($subscribers)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    /**
     * Those created in the look-back window.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'created_after' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'updated_after' => null, 'limit' => 1000];
    }
}
