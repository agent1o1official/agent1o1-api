<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Segment', 'Creates a tag (a static segment), optionally with some people in it.', ActionEffect::Write)]
class MailchimpCreateSegmentNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'name' => Field::required(Field::text('Name', null, 'VIP customers')),
            'emails' => Field::list('People to put in it', 'Email addresses.', 'ada@example.com'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $emails = array_map(fn (string $email): string => $this->email(['e' => $email], 'e'), $this->csv($config['emails'] ?? null));
        $segment = (array) $this->mailchimp($run, $config, 'POST', '/lists/'.$this->listId($config).'/segments', ['name' => $this->requiredString($config, 'name', 'The name'), 'static_segment' => $emails]);

        return ['id' => $segment['id'] ?? null, 'name' => $segment['name'] ?? null, 'member_count' => $segment['member_count'] ?? count($emails)];
    }
}
