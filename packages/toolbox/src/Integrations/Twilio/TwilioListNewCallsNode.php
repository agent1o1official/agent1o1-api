<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * "Call received". Twilio asks the number's own voice URL for what to do with a
 * call, which this app must not take over, so incoming calls are read from the
 * call log every minute instead. A call appears there as soon as it starts.
 */
#[Node('List Received Calls', 'Lists the calls the account received, newest first. As a trigger it starts the flow for each new call, within a minute.')]
#[Trigger('Twilio: Call received', 'Starts the flow when a call comes in to one of the account\'s numbers. Checks every minute.', itemsPath: 'calls', pollMinutes: 1, newestFirst: true)]
class TwilioListNewCallsNode extends TwilioListCallsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'to' => Field::dynamic('Received on', 'twilio.numbers', 'Only calls to this number. Leave empty for every number.', '+14155550123'),
            'limit' => Field::integer('Max results', null, 20, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $calls = array_map($this->shapeCall(...), $this->readCalls($run, [...$config, 'direction' => 'inbound', 'status' => 'any', 'from' => null]));

        return ['calls' => $calls, 'count' => count($calls)];
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['sid'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 100];
    }
}
