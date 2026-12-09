<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCampaigns;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unsubscribe', 'Unsubscribes a person from a mailing list.', ActionEffect::Write)]
class ZohoCampaignsUnsubscribeNode extends AbstractZohoCampaignsNode
{
    protected function configFields(): array
    {
        return [
            'list_key' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->key($config, 'list_key', 'The mailing list');
        $email = $this->email($config);

        $this->campaigns($run, $config, 'POST', 'json/listunsubscribe', ['listkey' => $list, 'contactinfo' => json_encode(['Contact Email' => $email])]);

        return ['unsubscribed' => true, 'email' => $email, 'list_key' => $list];
    }
}
