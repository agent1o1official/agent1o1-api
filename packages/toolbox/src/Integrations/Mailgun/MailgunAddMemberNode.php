<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add or Update List Member', 'Adds a person to a mailing list, or updates them if they are already on it. Safe to run twice.', ActionEffect::External)]
class MailgunAddMemberNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'list' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'name' => Field::text('Name'),
            'vars' => Field::advanced(Field::json('Custom data (JSON)', 'Stored with the member, e.g. {"plan": "pro"}.')),
            'subscribed' => Field::advanced(Field::select('Subscription', ['yes' => 'Subscribed', 'no' => 'Unsubscribed'], null, 'yes')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->listAddress($config);
        $vars = $this->decoded($config['vars'] ?? null, 'The custom data');

        $added = (array) $this->mailgun($run, $config, 'POST', "/v3/lists/{$list}/members", [
            'address' => $this->email($config),
            'name' => filled($config['name'] ?? null) ? $this->oneLine($config['name']) : null,
            'vars' => $vars === null ? null : json_encode($vars),
            'subscribed' => ($config['subscribed'] ?? 'yes') === 'no' ? 'no' : 'yes',
            'upsert' => 'yes',
        ]);

        return $this->shapeMember((array) ($added['member'] ?? ['address' => $this->email($config)]));
    }
}
