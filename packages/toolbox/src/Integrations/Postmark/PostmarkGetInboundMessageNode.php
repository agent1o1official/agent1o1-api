<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Received Email', 'Reads one received email: sender, recipients, text, HTML, the reply without the quoted history, and attachment details.', ActionEffect::Read)]
class PostmarkGetInboundMessageNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::text('Message id')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->inbound((array) $this->postmark($run, $config, 'GET', '/messages/inbound/'.$this->pathPart($config, 'message_id', 'The message id').'/details'));
    }
}
