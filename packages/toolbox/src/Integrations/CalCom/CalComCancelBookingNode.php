<?php

namespace Agent1o1\Toolbox\Integrations\CalCom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Cancel Booking', 'Cancels a booking and tells the attendees why.', ActionEffect::Destructive)]
class CalComCancelBookingNode extends AbstractCalComNode
{
    protected function configFields(): array
    {
        return [
            'booking_id' => Field::required(Field::text('Booking ID', 'From List Bookings or Create Booking.', 'abc123XYZ')),
            'reason' => Field::textarea('Reason', 'Shown to the attendees.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = trim((string) ($config['booking_id'] ?? ''));

        if (preg_match('/^[A-Za-z0-9_-]{6,64}$/', $id) !== 1) {
            throw new InvalidArgumentException('That is not a booking ID. Use the ID from List Bookings.');
        }

        $this->calComClient($run, $config)->request('POST', "/bookings/{$id}/cancel", body: array_filter(['cancellationReason' => filled($config['reason'] ?? null) ? mb_substr(trim((string) $config['reason']), 0, 1000) : null], fn (mixed $value): bool => $value !== null) ?: ['cancellationReason' => ''], headers: $this->version(self::BOOKINGS_VERSION));

        return ['booking_id' => $id, 'cancelled' => true];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'booking_id' => ['title' => 'Booking ID', 'description' => 'The booking cancelled.'],
                'cancelled' => ['title' => 'Cancelled', 'description' => 'True when it was cancelled.'],
            ],
        ];
    }
}
