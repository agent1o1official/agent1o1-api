<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Messages', 'Lists the messages of a folder (the inbox when none is chosen), newest first.', ActionEffect::Read)]
class ZohoMailListMessagesNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [
            'folder_id' => Field::advanced($this->folderField()),
            'unread_only' => Field::advanced(Field::boolean('Unread only', null, false)),
            'limit' => Field::integer('Max results', null, 25, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $messages = $this->listAll($run, $config, '/messages/view', array_filter([
            'folderId' => $this->optionalId($config, 'folder_id', 'The folder'),
            'status' => ($config['unread_only'] ?? false) ? 'unread' : null,
            'sortBy' => 'date',
            'sortorder' => 'false',
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 25, 500));

        return ['messages' => array_map($this->shapeMessage(...), $messages), 'count' => count($messages)];
    }
}
