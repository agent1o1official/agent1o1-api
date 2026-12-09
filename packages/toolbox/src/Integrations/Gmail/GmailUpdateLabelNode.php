<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Rename or Edit Label', 'Renames a label or changes where it shows. Only what is filled in changes.', ActionEffect::Write)]
class GmailUpdateLabelNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'label_id' => Field::required(Field::dynamic('Label', 'gmail.labels', null, 'Clients')),
            'name' => Field::text('New name', 'Use / for a nested label, e.g. Clients/Acme.'),
            'label_visibility' => Field::advanced(Field::select('In the label list', ['unchanged' => 'Leave as it is', 'labelShow' => 'Show', 'labelShowIfUnread' => 'Show if unread', 'labelHide' => 'Hide'], null, 'unchanged')),
            'message_visibility' => Field::advanced(Field::select('On messages', ['unchanged' => 'Leave as it is', 'show' => 'Show', 'hide' => 'Hide'], null, 'unchanged')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $labelVisibility = (string) ($config['label_visibility'] ?? 'unchanged');
        $messageVisibility = (string) ($config['message_visibility'] ?? 'unchanged');
        $body = array_filter([
            'name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null,
            'labelListVisibility' => in_array($labelVisibility, ['labelShow', 'labelShowIfUnread', 'labelHide'], true) ? $labelVisibility : null,
            'messageListVisibility' => in_array($messageVisibility, ['show', 'hide'], true) ? $messageVisibility : null,
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        $label = $this->patch($run, '/users/me/labels/'.$this->pathId($config, 'label_id', 'The label'), $config, $body);

        return ['id' => $label['id'] ?? $config['label_id'], 'name' => $label['name'] ?? null, 'type' => $label['type'] ?? null];
    }
}
