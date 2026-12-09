<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create List', 'Creates a marketing list.', ActionEffect::Write)]
class SendGridCreateListNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Newsletter')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = (array) $this->sendgrid($run, $config, 'POST', '/marketing/lists', ['name' => $this->requiredString($config, 'name', 'The name')]);

        return ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'contacts' => $list['contact_count'] ?? 0];
    }
}
