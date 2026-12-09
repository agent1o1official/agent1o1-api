<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Remove Suppression', 'Lets Mailgun send to an address again by taking it off a suppression list.', ActionEffect::Destructive)]
class MailgunRemoveSuppressionNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'kind' => Field::required(Field::select('From', ['bounces' => 'Bounces', 'unsubscribes' => 'Unsubscribes', 'complaints' => 'Spam complaints'], null, 'bounces')),
            'domain' => Field::advanced(Field::text('Domain', 'Another domain of the account. Empty uses the connection\'s.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $domain = $this->domain($run, $config);
        $kind = (string) ($config['kind'] ?? 'bounces');
        $email = $this->email($config);

        if (! in_array($kind, ['bounces', 'unsubscribes', 'complaints'], true)) {
            throw new InvalidArgumentException("\"{$kind}\" is not a suppression list.");
        }

        $response = $this->mailgunResponse($run, $config, 'DELETE', "/v3/{$domain}/{$kind}/".rawurlencode($email));

        if ($response->status() === 404) {
            return ['removed' => false, 'found' => false, 'email' => $email, 'kind' => $kind];
        }

        $this->assertOk($response);

        return ['removed' => true, 'found' => true, 'email' => $email, 'kind' => $kind];
    }
}
