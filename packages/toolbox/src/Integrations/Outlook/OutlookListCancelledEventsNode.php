<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Integrations\Outlook\Concerns\ReadsOutlookEvents;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Cancelled Events', 'Lists the events of a calendar that were cancelled, most recently changed first.', ActionEffect::Read)]
#[Trigger('Outlook: Event cancelled', 'Starts the flow when an event of the calendar is cancelled.', itemsPath: 'events', newestFirst: true)]
class OutlookListCancelledEventsNode extends AbstractOutlookNode implements SupportsTriggerMode
{
    use ActsAsTrigger, ReadsOutlookEvents;

    protected function configFields(): array
    {
        return [
            'calendar_id' => $this->calendarField(),
            'max_results' => Field::advanced(Field::integer('Max results', null, 50, 1, 100)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $events = $this->eventsOrderedBy($run, $config, 'lastModifiedDateTime', (int) ($config['max_results'] ?? 50));

        return ['events' => array_values(array_filter($events, fn (array $event): bool => $this->isCancelled($event)))];
    }

    /**
     * Read the widest page, so a burst between two polls isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 100];
    }
}
