<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Gets the account\'s name, plan and totals.', ActionEffect::Read)]
class MailchimpGetAccountNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $account = (array) $this->mailchimp($run, $config, 'GET', '/', query: ['fields' => 'account_name,email,role,pro_enabled,total_subscribers,first_name,last_name,login_id']);

        return ['account_name' => $account['account_name'] ?? null, 'email' => $account['email'] ?? null, 'role' => $account['role'] ?? null, 'plan_is_pro' => $account['pro_enabled'] ?? null, 'total_subscribers' => $account['total_subscribers'] ?? null];
    }
}
