<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Reply to Message', 'Replies to a message in its thread (reply-all when asked).', ActionEffect::External)]
class OutlookReplyToMessageNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
            'body' => Field::required(Field::textarea('Reply')),
            'reply_all' => Field::boolean('Reply all'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $action = ($config['reply_all'] ?? false) ? 'replyAll' : 'reply';

        return $this->post($run, '/me/messages/'.rawurlencode((string) $config['message_id'])."/{$action}", $config, [
            'comment' => $config['body'],
        ]);
    }
}
