<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Draft', 'Sends a draft made with Create Draft.', ActionEffect::External)]
class OutlookSendDraftNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::text('Draft id', 'The id Create Draft returned.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->post($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/send', $config);

        return ['sent' => true, 'message_id' => trim((string) $config['message_id'])];
    }
}
