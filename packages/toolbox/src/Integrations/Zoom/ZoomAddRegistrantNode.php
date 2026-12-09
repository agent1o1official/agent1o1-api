<?php

namespace Agent1o1\Toolbox\Integrations\Zoom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add Registrant', 'Registers a person for a meeting that needs registration and returns their own join link.', ActionEffect::External)]
class ZoomAddRegistrantNode extends AbstractZoomNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', null, '85012345678')),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'first_name' => Field::required(Field::text('First name', null, 'Ada')),
            'last_name' => Field::text('Last name'),
            'company' => Field::advanced(Field::text('Company')),
            'auto_approve' => Field::advanced(Field::boolean('Approve straight away', 'Skips the host’s approval step.', true)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->meetingId($config);
        $email = strtolower(trim((string) ($config['email'] ?? '')));
        $first = trim((string) ($config['first_name'] ?? ''));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("“{$email}” is not an email address.");
        }

        if ($first === '') {
            throw new InvalidArgumentException('The registrant needs a first name.');
        }

        $registrant = $this->zoomClient($run, $config)->post("/meetings/{$id}/registrants", array_filter([
            'email' => $email,
            'first_name' => mb_substr($first, 0, 64),
            'last_name' => filled($config['last_name'] ?? null) ? mb_substr(trim((string) $config['last_name']), 0, 64) : null,
            'org' => filled($config['company'] ?? null) ? mb_substr(trim((string) $config['company']), 0, 200) : null,
            'auto_approve' => (bool) ($config['auto_approve'] ?? true),
        ], fn (mixed $value): bool => $value !== null));

        return ['registrant_id' => $registrant['registrant_id'] ?? null, 'join_url' => $registrant['join_url'] ?? null, 'meeting_id' => $id, 'email' => $email];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'registrant_id' => ['title' => 'Registrant ID', 'description' => 'Zoom’s ID for the registration.'],
                'join_url' => ['title' => 'Their join link', 'description' => 'A link only this person should use. Send it to them.'],
                'meeting_id' => ['title' => 'Meeting ID', 'description' => 'The meeting.'],
                'email' => ['title' => 'Email', 'description' => 'The address registered.'],
            ],
        ];
    }
}
