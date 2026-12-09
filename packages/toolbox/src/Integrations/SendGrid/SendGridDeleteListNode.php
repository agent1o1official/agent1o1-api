<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete List', 'Deletes a marketing list, and optionally the contacts on it. This can\'t be undone.', ActionEffect::Destructive)]
class SendGridDeleteListNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'delete_contacts' => Field::advanced(Field::boolean('Delete the contacts too', 'Otherwise they stay in SendGrid, just off the list.', false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->identifier($config, 'list_id', 'The list');

        $this->sendgrid($run, $config, 'DELETE', '/marketing/lists/'.rawurlencode($id), query: ['delete_contacts' => ($config['delete_contacts'] ?? false) ? 'true' : 'false']);

        return ['deleted' => true, 'list_id' => $id];
    }
}
