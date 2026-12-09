<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCliq;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Direct Message', 'Sends a private message to a person by their email address.', ActionEffect::External)]
class ZohoCliqSendDirectMessageNode extends AbstractZohoCliqNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@acme.com')),
            'text' => Field::required(Field::textarea('Message')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $email = strtolower(trim((string) ($config['email'] ?? '')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException($email === '' ? 'The email address is required.' : "\"{$email}\" is not an email address.");
        }

        $sent = $this->cliq($run, $config, 'POST', '/buddies/'.rawurlencode($email).'/message', [], ['text' => $this->requiredString($config, 'text', 'The message')]);

        return ['sent' => true, 'email' => $email, 'id' => isset($sent['message_id']) ? (string) $sent['message_id'] : (isset($sent['id']) ? (string) $sent['id'] : null)];
    }
}
