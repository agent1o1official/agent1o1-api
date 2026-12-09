<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Validate Email', 'Checks whether an address can receive mail: deliverable, risky or not. Needs Mailgun\'s validation service on the plan.', ActionEffect::Read)]
class MailgunValidateEmailNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $result = (array) $this->mailgun($run, $config, 'GET', '/v4/address/validate', query: ['address' => $this->email($config)]);

        return ['email' => $result['address'] ?? $this->email($config), 'result' => $result['result'] ?? null, 'risk' => $result['risk'] ?? null, 'reason' => array_values((array) ($result['reason'] ?? [])), 'disposable' => (bool) ($result['is_disposable_address'] ?? false), 'role' => (bool) ($result['is_role_address'] ?? false), 'did_you_mean' => $result['did_you_mean'] ?? null];
    }
}
