<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Contact', 'Finds a marketing contact by email. Says whether they exist.', ActionEffect::Read)]
class SendGridGetContactNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $contact = $this->findContact($run, $config, $this->email($config));

        return $contact === null ? ['found' => false, 'email' => $this->email($config)] : [...$this->shapeContact($contact), 'found' => true];
    }
}
