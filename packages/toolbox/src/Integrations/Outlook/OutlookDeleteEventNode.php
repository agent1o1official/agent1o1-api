<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Event', 'Deletes a calendar event.', ActionEffect::Destructive)]
class OutlookDeleteEventNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'event_id' => Field::required(Field::dynamic('Event', 'outlook.events', 'Pick an upcoming event, or map an event ID.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->delete($run, '/me/events/'.rawurlencode((string) $config['event_id']), $config);
    }
}
