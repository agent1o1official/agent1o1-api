<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Audience', 'Creates an audience.', ActionEffect::Write)]
class ResendCreateAudienceNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Newsletter')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $audience = (array) $this->resend($run, $config, 'POST', '/audiences', ['name' => $this->requiredString($config, 'name', 'The name')]);

        return ['id' => $audience['id'] ?? null, 'name' => $audience['name'] ?? null];
    }
}
