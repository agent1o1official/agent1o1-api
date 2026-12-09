<?php

namespace Agent1o1\Toolbox\Integrations\CalCom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Booking', 'Books a meeting for someone at an open time and sends them the calendar invite.', ActionEffect::External)]
class CalComCreateBookingNode extends AbstractCalComNode
{
    protected function configFields(): array
    {
        return [
            'event_type_id' => Field::required(Field::integer('Meeting type', 'The number from List Event Types.', null, 1)),
            'start_at' => Field::required(Field::datetime('Starts at', 'An open time, e.g. one returned by List Available Slots.')),
            'timezone' => Field::text('Timezone of that time', 'How to read the start time. Times that end in Z or an offset ignore this. Defaults to UTC.', 'Europe/London'),
            'name' => Field::required(Field::text('Their name', null, 'Ada Lovelace')),
            'email' => Field::required(Field::text('Their email', null, 'ada@example.com')),
            'attendee_timezone' => Field::text('Their timezone', 'For the invite. Defaults to the timezone above.', 'America/New_York'),
            'notes' => Field::textarea('Notes', 'Added to the booking.'),
            'guests' => Field::advanced(Field::list('Other guests', 'Email addresses to invite along.', 'guest@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $email = strtolower(trim((string) ($config['email'] ?? '')));
        $name = trim((string) ($config['name'] ?? ''));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("“{$email}” is not an email address.");
        }

        if ($name === '') {
            throw new InvalidArgumentException('Give the person’s name.');
        }

        $start = $this->utc($config['start_at'] ?? null, $config['timezone'] ?? null, 'The start time');
        $zone = trim((string) ($config['attendee_timezone'] ?? '')) ?: (trim((string) ($config['timezone'] ?? '')) ?: 'UTC');
        $guests = array_values(array_filter(array_map(fn (mixed $guest): string => strtolower(trim((string) $guest)), is_array($config['guests'] ?? null) ? $config['guests'] : []), fn (string $guest): bool => filter_var($guest, FILTER_VALIDATE_EMAIL) !== false));

        $body = $this->calComClient($run, $config)->request('POST', '/bookings', body: array_filter([
            'start' => $start->format('Y-m-d\TH:i:s.000\Z'),
            'eventTypeId' => $this->eventTypeId($config),
            'attendee' => ['name' => $name, 'email' => $email, 'timeZone' => in_array($zone, timezone_identifiers_list(), true) ? $zone : 'UTC'],
            'guests' => $guests ?: null,
            'bookingFieldsResponses' => filled($config['notes'] ?? null) ? ['notes' => mb_substr(trim((string) $config['notes']), 0, 2000)] : null,
        ], fn (mixed $value): bool => $value !== null), headers: $this->version(self::BOOKINGS_VERSION));

        return $this->shapeBooking((array) ($body['data'] ?? []));
    }
}
