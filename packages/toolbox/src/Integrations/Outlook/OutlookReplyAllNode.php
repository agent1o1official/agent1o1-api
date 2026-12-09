<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Reply to All', 'Replies to everyone on a message, keeping the thread.', ActionEffect::External)]
class OutlookReplyAllNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
            'comment' => Field::required(Field::textarea('Reply')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comment = trim((string) ($config['comment'] ?? ''));

        if ($comment === '') {
            throw new InvalidArgumentException('The reply is required.');
        }

        $this->post($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/replyAll', $config, ['comment' => $comment]);

        return ['replied' => true, 'message_id' => trim((string) $config['message_id'])];
    }
}
