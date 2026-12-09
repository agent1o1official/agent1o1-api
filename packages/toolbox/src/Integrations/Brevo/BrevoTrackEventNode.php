<?php

namespace Agent1o1\Toolbox\Integrations\Brevo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('Track Event', 'Records an event for a contact (a purchase, a signup) that Brevo automations can start from.', ActionEffect::External)]
class BrevoTrackEventNode extends AbstractBrevoNode
{
    protected function configFields(): array
    {
        return [
            'event_name' => Field::required(Field::text('Event name', null, 'order_placed')),
            'email' => Field::required(Field::text('Contact email', null, 'ada@example.com')),
            'properties' => Field::json('Event properties (JSON)', 'Details of the event, e.g. {"total": 49}.'),
            'contact_properties' => Field::advanced(Field::json('Contact fields (JSON)', 'Set on the contact too, e.g. {"FIRSTNAME": "Ada"}.')),
            'time' => Field::advanced(Field::datetime('When it happened', 'Leave empty for now.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $name = $this->requiredString($config, 'event_name', 'The event name');

        $this->brevo($run, $config, 'POST', '/events', [
            'event_name' => $name,
            'event_date' => filled($config['time'] ?? null) ? Carbon::parse((string) $config['time'])->utc()->toIso8601String() : null,
            'identifiers' => ['email_id' => $this->email($config)],
            'contact_properties' => $this->decoded($config['contact_properties'] ?? null, 'The contact fields'),
            'event_properties' => $this->decoded($config['properties'] ?? null, 'The event properties'),
        ]);

        return ['tracked' => true, 'event' => $name, 'email' => $this->email($config)];
    }
}
