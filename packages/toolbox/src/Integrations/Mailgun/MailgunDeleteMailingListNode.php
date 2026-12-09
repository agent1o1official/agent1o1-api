<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Mailing List', 'Deletes a mailing list and its members. This can\'t be undone.', ActionEffect::Destructive)]
class MailgunDeleteMailingListNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'list' => Field::required($this->listField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->mailgun($run, $config, 'DELETE', '/v3/lists/'.$this->listAddress($config));

        return ['deleted' => true, 'list' => strtolower(trim((string) $config['list']))];
    }
}
