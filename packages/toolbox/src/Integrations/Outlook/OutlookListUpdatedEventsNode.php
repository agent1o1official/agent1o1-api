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

#[Node('List Updated Events', 'Lists the most recently changed events of a calendar.', ActionEffect::Read)]
#[Trigger('Outlook: Event updated', 'Starts the flow when an event of the calendar is added or changed.', itemsPath: 'events', newestFirst: true)]
class OutlookListUpdatedEventsNode extends AbstractOutlookNode implements SupportsTriggerMode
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

        return ['events' => array_values(array_filter($events, fn (array $event): bool => ! $this->isCancelled($event)))];
    }

    /**
     * An event is named by its id and the time it last changed: each change is a new event.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['id'] ?? '').':'.($item['lastModifiedDateTime'] ?? '');
    }

    /**
     * Read the widest page, so a burst between two polls isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 100];
    }
}
