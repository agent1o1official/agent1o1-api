<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Change Labels on Many Messages', 'Adds and removes labels on up to 1000 messages at once, e.g. mark a list read or archive it.', ActionEffect::Write)]
class GmailBatchModifyMessagesNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'message_ids' => Field::required(Field::list('Messages', 'One message id per row, e.g. from List Messages.', '18c2f0a1b2c3d4e5')),
            'add_label_ids' => Field::dynamic('Add labels', 'gmail.labels', multiple: true, type: 'array'),
            'remove_label_ids' => Field::dynamic('Remove labels', 'gmail.labels', 'Remove UNREAD to mark as read, INBOX to archive.', multiple: true, type: 'array'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $ids = $config['message_ids'] ?? [];
        $ids = array_values(array_unique(array_filter(array_map(fn (mixed $id): string => trim((string) $id), is_array($ids) ? $ids : (preg_split('/[\s,]+/', (string) $ids) ?: [])))));
        $add = array_values(array_filter((array) ($config['add_label_ids'] ?? [])));
        $remove = array_values(array_filter((array) ($config['remove_label_ids'] ?? [])));

        if ($ids === [] || count($ids) > 1000) {
            throw new InvalidArgumentException('Give between 1 and 1000 message ids.');
        }

        if ($add === [] && $remove === []) {
            throw new InvalidArgumentException('Pick labels to add or remove.');
        }

        $this->post($run, '/users/me/messages/batchModify', $config, ['ids' => $ids, 'addLabelIds' => $add, 'removeLabelIds' => $remove]);

        return ['modified' => count($ids), 'message_ids' => $ids];
    }
}
