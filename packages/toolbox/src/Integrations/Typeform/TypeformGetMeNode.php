<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Gets the account the token belongs to: its email, alias and language.', ActionEffect::Read)]
class TypeformGetMeNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = (array) $this->typeform($run, $config, 'GET', '/me');

        return ['user_id' => $me['user_id'] ?? null, 'email' => $me['email'] ?? null, 'alias' => $me['alias'] ?? null, 'language' => $me['language'] ?? null];
    }
}
