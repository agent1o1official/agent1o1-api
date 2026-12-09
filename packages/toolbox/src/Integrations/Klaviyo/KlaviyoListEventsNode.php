<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Events', 'Lists the events of one metric (Placed Order, Unsubscribed from Email Marketing, …), newest first. As a trigger it starts the flow for each new event.', ActionEffect::Read)]
#[Trigger('Klaviyo: New event', 'Starts the flow when Klaviyo records an event of the kind you pick (an order, a signup, an unsubscribe).', itemsPath: 'events', newestFirst: true)]
class KlaviyoListEventsNode extends AbstractKlaviyoNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'metric_id' => Field::required(Field::dynamic('Event kind', 'klaviyo.metrics', 'Pick a metric, e.g. Placed Order.', 'Placed Order')),
            'since' => Field::advanced(Field::datetime('Since', 'Only events at or after this time.')),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $metric = $this->resourceId($config, 'metric_id', 'The event kind');
        $filters = ['equals(metric_id,'.$this->quote($metric).')'];

        if (filled($config['since'] ?? null)) {
            $filters[] = 'greater-or-equal(datetime,'.Carbon::parse((string) $config['since'])->utc()->format('Y-m-d\\TH:i:s\\Z').')';
        }

        [$events, $included] = $this->listAll($run, $config, '/events', ['filter' => count($filters) === 1 ? $filters[0] : 'and('.implode(',', $filters).')', 'sort' => '-datetime', 'include' => 'metric'], $this->limit($config, 50, 10000), 200);
        $metricName = data_get(collect($included)->firstWhere('id', $metric), 'attributes.name');

        return ['events' => array_map(fn (array $event): array => [
            'id' => $event['id'] ?? null,
            'metric_id' => $metric,
            'metric' => $metricName,
            'occurred_at' => data_get($event, 'attributes.datetime'),
            'profile_id' => data_get($event, 'relationships.profile.data.id'),
            'value' => data_get($event, 'attributes.event_properties.$value'),
            'properties' => (object) (array) data_get($event, 'attributes.event_properties', []),
        ], $events), 'count' => count($events)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'since' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 1000];
    }
}
