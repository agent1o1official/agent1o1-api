<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove List Member', 'Takes a person off a mailing list.', ActionEffect::Destructive)]
class MailgunRemoveMemberNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'list' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $email = $this->email($config);
        $response = $this->mailgunResponse($run, $config, 'DELETE', '/v3/lists/'.$this->listAddress($config).'/members/'.rawurlencode($email));

        if ($response->status() === 404) {
            return ['removed' => false, 'found' => false, 'email' => $email];
        }

        $this->assertOk($response);

        return ['removed' => true, 'found' => true, 'email' => $email];
    }
}
