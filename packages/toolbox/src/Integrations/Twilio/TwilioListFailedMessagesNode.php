<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * "Message failed". Reads recently sent messages every two minutes and keeps the
 * ones Twilio could not deliver (failed, or undelivered to the phone). Twilio
 * only reports that after the send, so a message becomes an item when its status
 * turns to failed or undelivered.
 */
#[Node('List Failed Messages', 'Lists the messages sent from the account that Twilio could not deliver, newest first. As a trigger it starts the flow for each message that fails.', ActionEffect::Read)]
#[Trigger('Twilio: Message failed', 'Starts the flow when a message sent from the account fails or is not delivered.', itemsPath: 'messages', pollMinutes: 2, newestFirst: true)]
class TwilioListFailedMessagesNode extends TwilioListMessagesNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'from' => Field::dynamic('Sent from', 'twilio.numbers', 'Only messages sent from this number. Leave empty for every number.', '+14155550123'),
            'limit' => Field::integer('Max results', null, 20, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $limit = $this->limit($config, 20);
        $failed = [];

        foreach (['failed', 'undelivered'] as $status) {
            array_push($failed, ...$this->readMessages($run, [...$config, 'to' => null, 'direction' => 'outbound', 'status' => $status, 'limit' => $limit]));
        }

        usort($failed, fn (array $a, array $b): int => (int) strtotime((string) ($b['date_created'] ?? '')) <=> (int) strtotime((string) ($a['date_created'] ?? '')));
        $messages = array_map($this->shapeMessage(...), array_slice($failed, 0, $limit));

        return ['messages' => $messages, 'count' => count($messages)];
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
