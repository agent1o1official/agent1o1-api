<?php

namespace App\Nodes\Integrations\Calendly;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\Calendly\CalendlyClient;

#[Node('Create Scheduling Link', 'Creates a booking link for one meeting type that works once, to send a lead who should book a single time with you.', ActionEffect::Write)]
class CalendlyCreateSchedulingLinkNode extends AbstractCalendlyNode
{
    protected function configFields(): array
    {
        return [
            'event_type' => Field::required(Field::text('Meeting type', 'The meeting type’s ID or address, from List Event Types.', 'a1b2c3d4-0000-0000-0000-000000000000')),
            'uses' => Field::integer('Times it can be used', 'After this many bookings the link stops working.', 1, 1, 1),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->idFrom($config, 'event_type', 'a meeting type');

        $link = (array) ($this->calendlyClient($run, $config)->post('/scheduling_links', [
            'max_event_count' => 1,
            'owner' => CalendlyClient::API_URL."/event_types/{$id}",
            'owner_type' => 'EventType',
        ])['resource'] ?? []);

        return ['booking_url' => $link['booking_url'] ?? null, 'event_type_id' => $id];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'booking_url' => ['title' => 'Booking link', 'description' => 'A one-time link to send the person.'],
                'event_type_id' => ['title' => 'Meeting type', 'description' => 'The meeting type it books.'],
            ],
        ];
    }
}
