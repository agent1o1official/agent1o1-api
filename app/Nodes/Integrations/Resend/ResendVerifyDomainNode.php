<?php

namespace App\Nodes\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Verify Domain', 'Asks Resend to check a domain\'s DNS records again.', ActionEffect::Write)]
class ResendVerifyDomainNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'domain_id' => Field::required(Field::dynamic('Domain', 'resend.domains', null, 'example.com')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $this->resend($run, $config, 'POST', '/domains/'.$this->pathPart($config, 'domain_id', 'The domain').'/verify');

        return ['verification_started' => true, 'domain_id' => trim((string) $config['domain_id'])];
    }
}
