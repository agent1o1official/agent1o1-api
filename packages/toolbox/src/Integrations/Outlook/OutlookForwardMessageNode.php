<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Forward Message', 'Forwards a message, with its attachments, to other people with a note of your own.', ActionEffect::External)]
class OutlookForwardMessageNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'message_id' => Field::required(Field::dynamic('Message', 'outlook.messages', 'Pick a recent email, or map a message ID from an earlier step.')),
            'to' => Field::required(Field::emails('Forward to')),
            'comment' => Field::textarea('Your note', 'Written above the forwarded message.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $to = $this->recipients($config['to'] ?? '');

        if ($to === []) {
            throw new InvalidArgumentException('At least one recipient is required.');
        }

        $this->post($run, '/me/messages/'.$this->pathId($config, 'message_id', 'The message').'/forward', $config, ['comment' => (string) ($config['comment'] ?? ''), 'toRecipients' => $to]);

        return ['forwarded' => true, 'message_id' => trim((string) $config['message_id']), 'to' => array_column(array_column($to, 'emailAddress'), 'address')];
    }
}
