<?php

namespace App\Nodes\Integrations\Calendly;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Event', 'Gets one booked meeting’s details: when, where, who is hosting and whether it was cancelled.', ActionEffect::Read)]
class CalendlyGetEventNode extends AbstractCalendlyNode
{
    protected function configFields(): array
    {
        return [
            'event' => Field::required(Field::text('Meeting', 'The event ID, or its whole address, from List Scheduled Events.', 'a1b2c3d4-0000-0000-0000-000000000000')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $id = $this->idFrom($config, 'event', 'a booked meeting');

        return $this->shapeEvent((array) ($this->call($run, $config, 'GET', self::API_URL."/scheduled_events/{$id}")['resource'] ?? []));
    }
}
