<?php

namespace Agent1o1\Toolbox\Integrations\DropboxSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Remind Signer', 'Sends a signer a reminder to sign. Dropbox Sign allows one reminder per signer every so often.', ActionEffect::External)]
class DropboxSignRemindNode extends AbstractDropboxSignNode
{
    protected function configFields(): array
    {
        return [
            'signature_request_id' => Field::required(Field::text('Request ID', null, 'fa5c8a0b0f492d768749333ad6fcc214c111e967')),
            'email' => Field::required(Field::text('Signer’s email', 'Who to remind. They must be a signer on the request.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requestId($config);
        $email = strtolower(trim((string) ($config['email'] ?? '')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("“{$email}” is not an email address.");
        }

        $this->dropboxSignClient($run, $config)->post("/signature_request/remind/{$id}", ['email_address' => $email]);

        return ['signature_request_id' => $id, 'reminded' => $email];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'signature_request_id' => ['title' => 'Request ID', 'description' => 'The request.'],
                'reminded' => ['title' => 'Reminded', 'description' => 'The email address reminded.'],
            ],
        ];
    }
}
