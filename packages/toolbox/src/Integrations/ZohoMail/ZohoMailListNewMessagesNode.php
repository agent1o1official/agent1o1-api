<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * The newest messages of a folder (the inbox when none is chosen), as a reader and
 * as a trigger. Zoho Mail has no way to register a push through its API, so a poll
 * reads the newest page and the poll's own dedupe by message id decides what runs.
 */
#[Node('List New Messages', 'Lists the newest messages of a folder, newest first. As a trigger it starts the flow for each new one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Mail: New mail', 'Starts the flow when a new message arrives in a Zoho Mail folder. Checked every few minutes.', itemsPath: 'messages', newestFirst: true)]
class ZohoMailListNewMessagesNode extends AbstractZohoMailNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'folder_id' => Field::advanced($this->folderField()),
            'unread_only' => Field::advanced(Field::boolean('Unread only', null, false)),
            'limit' => Field::integer('Max results', null, 25, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $messages = $this->listAll($run, $config, '/messages/view', array_filter([
            'folderId' => $this->optionalId($config, 'folder_id', 'The folder'),
            'status' => ($config['unread_only'] ?? false) ? 'unread' : null,
            'sortBy' => 'date',
            'sortorder' => 'false',
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 25, 200));

        return ['messages' => array_map($this->shapeMessage(...), $messages), 'count' => count($messages)];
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
