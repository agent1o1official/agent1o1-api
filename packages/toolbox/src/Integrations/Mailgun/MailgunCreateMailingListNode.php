<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Mailing List', 'Creates a mailing list with its own address (mail sent to the address goes to every member).', ActionEffect::Write)]
class MailgunCreateMailingListNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'address' => Field::required(Field::text('List address', null, 'news@mg.example.com')),
            'name' => Field::text('Name'),
            'description' => Field::textarea('Description'),
            'access_level' => Field::advanced(Field::select('Who can post', ['readonly' => 'Only you', 'members' => 'Members', 'everyone' => 'Anyone'], null, 'readonly')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $address = $this->email($config, 'address');
        $level = in_array($config['access_level'] ?? 'readonly', ['readonly', 'members', 'everyone'], true) ? ($config['access_level'] ?? 'readonly') : 'readonly';

        $created = (array) $this->mailgun($run, $config, 'POST', '/v3/lists', ['address' => $address, 'name' => filled($config['name'] ?? null) ? $this->oneLine($config['name']) : null, 'description' => filled($config['description'] ?? null) ? trim((string) $config['description']) : null, 'access_level' => $level]);

        return ['address' => data_get($created, 'list.address', $address), 'name' => data_get($created, 'list.name'), 'access_level' => data_get($created, 'list.access_level', $level)];
    }
}
