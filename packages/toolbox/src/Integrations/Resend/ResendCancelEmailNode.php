<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Cancel Scheduled Email', 'Cancels an email that is scheduled and has not been sent yet.', ActionEffect::Write)]
class ResendCancelEmailNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'email_id' => Field::required(Field::text('Email id')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->pathPart($config, 'email_id', 'The email id');

        $this->resend($run, $config, 'POST', "/emails/{$id}/cancel");

        return ['canceled' => true, 'id' => trim((string) $config['email_id'])];
    }
}
