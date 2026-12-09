<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Str;

#[Node('List Events', 'Lists what happened on the account (a payment succeeded, an invoice was paid, a subscription ended), newest first. Stripe keeps events for 30 days. As a trigger it starts the flow once for each new event, instantly.', ActionEffect::Read)]
#[Trigger('Stripe: New event', 'Starts the flow once for each Stripe event you pick (a payment, an invoice, a subscription change), with the object it is about.', itemsPath: 'events', newestFirst: true)]
class StripeListEventsNode extends AbstractStripeNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for events made since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    /**
     * Event names Stripe filters on its side in one call.
     */
    private const int SERVER_FILTER_LIMIT = 20;

    protected function configFields(): array
    {
        return [
            'types' => Field::list('Event types', 'Leave empty for every event. Names such as payment_intent.succeeded or invoice.paid; customer.* takes a whole group.', 'payment_intent.succeeded'),
            'since' => Field::advanced(Field::datetime('Created after', 'Only events at or after this time.')),
            'until' => Field::advanced(Field::datetime('Created before', 'Only events at or before this time.')),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $types = $this->eventTypes($config);
        $result = $this->listAll($run, $config, '/events', [
            'type' => count($types) === 1 ? $types[0] : null,
            'types' => count($types) > 1 && count($types) <= self::SERVER_FILTER_LIMIT && ! Str::contains(implode('', $types), '*') ? $types : null,
            'created' => $this->createdRange($config),
        ], $this->limit($config));

        // Stripe filters on its side when it can; this makes the answer the same when it can't.
        $events = array_values(array_filter($result['items'], fn (array $event): bool => ($types === [] || Str::is($types, (string) ($event['type'] ?? ''))) && $this->acceptsEvent($event)));

        return ['events' => array_map(fn (array $event): array => $this->shapeEvent($event), $events), 'count' => count($events), 'has_more' => $result['has_more']];
    }

    /**
     * Whether an event of the right type is one the node is about (a trigger
     * preset narrows it further).
     *
     * @param  array<string, mixed>  $event
     */
    protected function acceptsEvent(array $event): bool
    {
        return true;
    }

    /**
     * The event names the step is about, as typed.
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    public function eventTypes(array $config): array
    {
        $types = $config['types'] ?? [];

        if (is_string($types)) {
            $types = preg_split('/[\s,]+/', $types) ?: [];
        }

        return array_values(array_unique(array_filter(array_map(fn (mixed $type): string => trim((string) $type), (array) $types), fn (string $type): bool => preg_match('/^[a-z0-9_.*]+$/', $type) === 1 && $type !== '*')));
    }

    /**
     * An event's id: it never changes and is unique to the event, so a run
     * starts once for it however many times Stripe delivers it or a poll sees it.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['id'] ?? '');
    }

    /**
     * Events of the last few hours, with a wide page.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'since' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'until' => null, 'limit' => 500];
    }
}
