<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update List Member', 'Changes a list member\'s name, data or subscription. Only what is filled in changes.', ActionEffect::Write)]
class MailgunUpdateMemberNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'list' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'name' => Field::text('Name'),
            'vars' => Field::advanced(Field::json('Custom data (JSON)')),
            'subscribed' => Field::advanced(Field::select('Subscription', ['unchanged' => 'Leave as it is', 'yes' => 'Subscribed', 'no' => 'Unsubscribed'], null, 'unchanged')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $vars = $this->decoded($config['vars'] ?? null, 'The custom data');
        $subscribed = (string) ($config['subscribed'] ?? 'unchanged');
        $form = [
            'name' => filled($config['name'] ?? null) ? $this->oneLine($config['name']) : null,
            'vars' => $vars === null ? null : json_encode($vars),
            'subscribed' => in_array($subscribed, ['yes', 'no'], true) ? $subscribed : null,
        ];

        if (array_filter($form, fn (mixed $value): bool => $value !== null) === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        $updated = (array) $this->mailgun($run, $config, 'PUT', '/v3/lists/'.$this->listAddress($config).'/members/'.rawurlencode($this->email($config)), $form);

        return $this->shapeMember((array) ($updated['member'] ?? ['address' => $this->email($config)]));
    }
}
