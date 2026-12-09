<?php

namespace Agent1o1\Toolbox\Integrations\CalCom;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Bookings', 'Lists the meetings people have booked with you, by status. As a trigger it starts the flow for each new booking.', ActionEffect::Read)]
#[Trigger('Cal.com: New booking', 'Starts the flow when someone books a meeting with you, so you can prepare, notify the team or add them to your CRM.', itemsPath: 'bookings')]
class CalComListBookingsNode extends AbstractCalComNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'status' => Field::select('Show', ['upcoming' => 'Upcoming', 'past' => 'Past', 'cancelled' => 'Cancelled', 'unconfirmed' => 'Waiting for confirmation'], null, 'upcoming'),
            'attendee_email' => Field::advanced(Field::text('Only bookings by', 'An attendee’s email address.')),
            'limit' => Field::integer('Most bookings', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = in_array($config['status'] ?? 'upcoming', ['upcoming', 'past', 'cancelled', 'unconfirmed'], true) ? $config['status'] ?? 'upcoming' : 'upcoming';

        $body = $this->calComClient($run, $config)->request('GET', '/bookings', query: [
            'status' => $status,
            'attendeeEmail' => filled($config['attendee_email'] ?? null) ? strtolower(trim((string) $config['attendee_email'])) : null,
            'take' => max(1, min(100, (int) ($config['limit'] ?? 25))),
            'sortStart' => 'asc',
        ], headers: $this->version(self::BOOKINGS_VERSION));

        $bookings = array_map(fn (mixed $booking): array => $this->shapeBooking((array) $booking), (array) ($body['data'] ?? []));

        return ['bookings' => $bookings, 'count' => count($bookings)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'bookings' => ['title' => 'Bookings', 'description' => 'Each: booking_id, title, status, start_time, end_time, meeting_url and attendees.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['booking_id'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'status' => 'upcoming', 'attendee_email' => null, 'limit' => 100];
    }
}
