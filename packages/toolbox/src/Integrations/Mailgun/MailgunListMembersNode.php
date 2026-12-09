<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Members', 'Lists the people on a mailing list, optionally only subscribed or unsubscribed.', ActionEffect::Read)]
class MailgunListMembersNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'list' => Field::required($this->listField()),
            'subscribed' => Field::advanced(Field::select('Show', ['any' => 'Everyone', 'yes' => 'Subscribed', 'no' => 'Unsubscribed'], null, 'any')),
            'limit' => Field::integer('Max results', null, 100, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $filter = (string) ($config['subscribed'] ?? 'any');
        $members = $this->listAll($run, $config, '/v3/lists/'.$this->listAddress($config).'/members/pages', ['subscribed' => in_array($filter, ['yes', 'no'], true) ? $filter : null], $this->limit($config, 100, 10000), 100);

        return ['members' => array_map($this->shapeMember(...), $members), 'count' => count($members)];
    }
}
