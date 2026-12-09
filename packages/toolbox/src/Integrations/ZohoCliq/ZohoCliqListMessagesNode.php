<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCliq;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * The latest messages of a channel or chat, as a reader and as a trigger. Cliq
 * bots and webhooks are set up in Cliq itself (a bot can post to the generic
 * Webhook trigger for instant delivery); this trigger polls the newest page and
 * the poll's own dedupe by message id decides what runs.
 */
#[Node('List Messages', 'Lists the latest messages of a channel or chat, newest first. As a trigger it starts the flow for each new one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Cliq: Message received', 'Starts the flow when a message is posted in a Zoho Cliq channel or chat. Checked every few minutes.', itemsPath: 'messages', newestFirst: true)]
class ZohoCliqListMessagesNode extends AbstractZohoCliqNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'channel' => $this->channelField(),
            'chat_id' => Field::advanced(Field::text('Or a chat id', 'Used when no channel is chosen.')),
            'limit' => Field::integer('Max results', null, 25, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->readMessages($run, $config);
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['id'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 100];
    }
}
