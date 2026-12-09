<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Suppress Address', 'Stops Mailgun sending to an address: as a bounce, an unsubscribe or a spam complaint.', ActionEffect::External)]
class MailgunAddSuppressionNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'kind' => Field::required(Field::select('As', ['bounces' => 'Bounce', 'unsubscribes' => 'Unsubscribe', 'complaints' => 'Spam complaint'], null, 'unsubscribes')),
            'reason' => Field::advanced(Field::text('Reason', 'For a bounce: why. For an unsubscribe: the tag it applies to (empty is all).')),
            'domain' => Field::advanced(Field::text('Domain', 'Another domain of the account. Empty uses the connection\'s.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $domain = $this->domain($run, $config);
        $kind = (string) ($config['kind'] ?? 'unsubscribes');
        $email = $this->email($config);
        $reason = $this->oneLine($config['reason'] ?? '');

        $form = match ($kind) {
            'bounces' => ['address' => $email, 'error' => $reason === '' ? null : $reason],
            'unsubscribes' => ['address' => $email, 'tag' => $reason === '' ? '*' : $reason],
            'complaints' => ['address' => $email],
            default => throw new InvalidArgumentException("\"{$kind}\" is not a suppression list."),
        };

        $this->mailgun($run, $config, 'POST', "/v3/{$domain}/{$kind}", $form);

        return ['suppressed' => true, 'email' => $email, 'kind' => $kind];
    }
}
