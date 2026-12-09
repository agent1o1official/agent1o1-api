<?php

namespace Agent1o1\Toolbox\Integrations\Calendly;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Carbon\CarbonImmutable;

#[Node('List Scheduled Events', 'Lists the meetings people have booked with you, by date and status. As a trigger it starts the flow for each new booking.', ActionEffect::Read)]
#[Trigger('Calendly: New booking', 'Starts the flow when someone books a meeting with you, so you can prepare, notify the team or add them to your CRM.', itemsPath: 'events')]
class CalendlyListScheduledEventsNode extends AbstractCalendlyNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'status' => Field::select('Status', ['active' => 'Booked', 'canceled' => 'Cancelled'], null, 'active'),
            'from' => Field::datetime('From', 'Meetings starting at or after this. Leave empty for now.'),
            'until' => Field::datetime('Until', 'Meetings starting before this. Leave empty for no limit.'),
            'limit' => Field::integer('Most meetings', null, 50, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = $this->me($run, $config);

        $body = $this->calendlyClient($run, $config)->get('/scheduled_events', [
            'user' => $me['uri'],
            'status' => ($config['status'] ?? 'active') === 'canceled' ? 'canceled' : 'active',
            'min_start_time' => filled($config['from'] ?? null) ? $this->iso($config['from']) : now()->utc()->format('Y-m-d\TH:i:s\Z'),
            'max_start_time' => filled($config['until'] ?? null) ? $this->iso($config['until']) : null,
            'count' => max(1, min(100, (int) ($config['limit'] ?? 50))),
            'sort' => 'start_time:asc',
        ]);

        $events = array_map(fn (mixed $event): array => $this->shapeEvent((array) $event), (array) ($body['collection'] ?? []));

        return ['events' => $events, 'count' => count($events)];
    }

    private function iso(mixed $value): string
    {
        return $this->utcFromAny($value)->format('Y-m-d\TH:i:s\Z');
    }

    private function utcFromAny(mixed $value): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $value)->utc();
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'events' => ['title' => 'Meetings', 'description' => 'Each: event_id, name, status, start_time, end_time, join_url, invitees and hosts.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['event_id'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'status' => 'active', 'from' => now()->toIso8601String(), 'until' => null, 'limit' => 100];
    }
}
