<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

/**
 * "Recording ready". Reads the account's recordings every two minutes; a
 * recording is listed once it is complete.
 */
#[Node('List New Recordings', 'Lists call recordings, newest first. As a trigger it starts the flow for each recording that becomes available.', ActionEffect::Read)]
#[Trigger('Twilio: Recording ready', 'Starts the flow when a call recording is ready. Checks every two minutes.', itemsPath: 'recordings', pollMinutes: 2, newestFirst: true)]
class TwilioListNewRecordingsNode extends TwilioListRecordingsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    public function triggerItemId(array $item): string
    {
        return (string) ($item['sid'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 100];
    }
}
