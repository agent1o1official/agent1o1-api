<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Verify Domain', 'Asks Resend to check a domain\'s DNS records again.', ActionEffect::Write)]
class ResendVerifyDomainNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'domain_id' => Field::required(Field::dynamic('Domain', 'resend.domains', null, 'example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->resend($run, $config, 'POST', '/domains/'.$this->pathPart($config, 'domain_id', 'The domain').'/verify');

        return ['verification_started' => true, 'domain_id' => trim((string) $config['domain_id'])];
    }
}
