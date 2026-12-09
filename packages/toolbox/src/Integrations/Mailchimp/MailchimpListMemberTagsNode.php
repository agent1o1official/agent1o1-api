<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Member Tags', 'Lists the tags a person has.', ActionEffect::Read)]
class MailchimpListMemberTagsNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tags = array_values(array_filter((array) data_get((array) $this->mailchimp($run, $config, 'GET', $this->memberPath($config).'/tags', query: ['count' => 1000]), 'tags', []), 'is_array'));

        return ['tags' => array_map(fn (array $tag): string => (string) $tag['name'], $tags), 'count' => count($tags)];
    }
}
