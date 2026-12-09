<?php

namespace Agent1o1\Toolbox\Integrations\Calendly;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Cancel Event', 'Cancels a booked meeting and tells the invitees why. Calendly may limit this to paid plans.', ActionEffect::Destructive)]
class CalendlyCancelEventNode extends AbstractCalendlyNode
{
    protected function configFields(): array
    {
        return [
            'event' => Field::required(Field::text('Meeting', 'The event ID, or its whole address.', 'a1b2c3d4-0000-0000-0000-000000000000')),
            'reason' => Field::textarea('Reason', 'Shown to the invitees.', 'Something came up; we will send a new time shortly.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->idFrom($config, 'event', 'a booked meeting');
        $reason = trim((string) ($config['reason'] ?? ''));

        $this->calendlyClient($run, $config)->post("/scheduled_events/{$id}/cancellation", array_filter(['reason' => $reason !== '' ? mb_substr($reason, 0, 10000) : null], fn (mixed $value): bool => $value !== null) ?: ['reason' => '']);

        return ['event_id' => $id, 'cancelled' => true];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'event_id' => ['title' => 'Event ID', 'description' => 'The meeting cancelled.'],
                'cancelled' => ['title' => 'Cancelled', 'description' => 'True when it was cancelled.'],
            ],
        ];
    }
}
