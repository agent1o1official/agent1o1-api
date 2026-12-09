<?php

namespace Agent1o1\Toolbox\Integrations\Gmail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Label', 'Creates a label. Use "Parent/Child" in the name to nest it.', ActionEffect::Write)]
class GmailCreateLabelNode extends AbstractGmailNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Label name', null, 'Clients/Acme')),
            'show_in_message_list' => Field::boolean('Show in the message list', 'Hide it to keep the label out of the way.', true),
            'show_in_label_list' => Field::select('Show in the sidebar', [
                'labelShow' => 'Always',
                'labelShowIfUnread' => 'Only with unread mail',
                'labelHide' => 'Never',
            ], null, 'labelShow'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, '/users/me/labels', $config, [
            'name' => $config['name'],
            'messageListVisibility' => ($config['show_in_message_list'] ?? true) ? 'show' : 'hide',
            'labelListVisibility' => $config['show_in_label_list'] ?? 'labelShow',
        ]);
    }
}
