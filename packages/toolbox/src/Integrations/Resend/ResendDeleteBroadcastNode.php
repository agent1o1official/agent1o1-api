<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Broadcast', 'Deletes a broadcast that has not been sent. This can\'t be undone.', ActionEffect::Destructive)]
class ResendDeleteBroadcastNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'broadcast_id' => Field::required(Field::text('Broadcast id')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->resend($run, $config, 'DELETE', '/broadcasts/'.$this->pathPart($config, 'broadcast_id', 'The broadcast id'));

        return ['deleted' => true, 'broadcast_id' => trim((string) $config['broadcast_id'])];
    }
}
