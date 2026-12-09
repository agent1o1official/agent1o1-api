<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Email', 'Reads a sent email: its recipients, subject and latest status (delivered, bounced, opened...).', ActionEffect::Read)]
class ResendGetEmailNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'email_id' => Field::required(Field::text('Email id', 'The id Send Email returned.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeEmail((array) $this->resend($run, $config, 'GET', '/emails/'.$this->pathPart($config, 'email_id', 'The email id')));
    }
}
