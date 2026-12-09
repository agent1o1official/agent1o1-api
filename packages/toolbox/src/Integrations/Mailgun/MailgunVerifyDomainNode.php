<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Verify Domain', 'Asks Mailgun to check the domain\'s DNS records again.', ActionEffect::Write)]
class MailgunVerifyDomainNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'domain' => Field::advanced(Field::text('Domain', 'Another domain of the account. Empty uses the connection\'s.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->mailgun($run, $config, 'PUT', '/v4/domains/'.$this->domain($run, $config).'/verify', []);

        return ['state' => data_get($found, 'domain.state'), 'verified' => data_get($found, 'domain.state') === 'active'];
    }
}
