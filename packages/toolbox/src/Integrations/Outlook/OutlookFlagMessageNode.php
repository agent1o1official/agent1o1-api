<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Flag Message', 'Flags a message for follow-up, marks the follow-up done, or clears the flag.', ActionEffect::Write)]
class OutlookFlagMessageNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
            'flag' => Field::select('Flag', ['flagged' => 'Flag for follow-up', 'complete' => 'Mark complete', 'notFlagged' => 'Clear the flag'], null, 'flagged'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $flag = in_array($config['flag'] ?? 'flagged', ['flagged', 'complete', 'notFlagged'], true) ? ($config['flag'] ?? 'flagged') : 'flagged';

        $this->patch($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message'), $config, ['flag' => ['flagStatus' => $flag]]);

        return ['message_id' => trim((string) $config['message_id']), 'flag' => $flag];
    }
}
