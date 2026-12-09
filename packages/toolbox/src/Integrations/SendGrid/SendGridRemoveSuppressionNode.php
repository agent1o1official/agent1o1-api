<?php

namespace Agent1o1\Toolbox\Integrations\SendGrid;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Remove from Suppression List', 'Takes an address off a suppression list so SendGrid will try to send to it again.', ActionEffect::Destructive)]
class SendGridRemoveSuppressionNode extends AbstractSendGridNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'group' => Field::required(Field::select('List', ['bounces' => 'Bounces', 'blocks' => 'Blocks', 'spam_reports' => 'Spam reports', 'invalid_emails' => 'Invalid emails', 'unsubscribes' => 'Global unsubscribes'], null, 'bounces')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $email = $this->email($config);
        $group = (string) ($config['group'] ?? 'bounces');

        if (! in_array($group, ['bounces', 'blocks', 'spam_reports', 'invalid_emails', 'unsubscribes'], true)) {
            throw new InvalidArgumentException("\"{$group}\" is not a suppression list.");
        }

        $path = $group === 'unsubscribes' ? '/asm/suppressions/global/' : '/suppression/'.$group.'/';
        $this->sendgrid($run, $config, 'DELETE', $path.rawurlencode($email));

        return ['removed' => true, 'email' => $email, 'group' => $group];
    }
}
