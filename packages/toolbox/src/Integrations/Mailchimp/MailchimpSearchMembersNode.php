<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Members', 'Finds people by part of an email address or name, in one audience or all of them.', ActionEffect::Read)]
class MailchimpSearchMembersNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::text('Search for', 'Part of an email address, first name or last name.', 'ada')),
            'list_id' => Field::advanced($this->audienceField('Only this audience. Leave empty to search all.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $result = (array) $this->mailchimp($run, $config, 'GET', '/search-members', query: [
            'query' => $this->requiredString($config, 'query', 'The search text'),
            'list_id' => filled($config['list_id'] ?? null) ? $this->listId($config) : null,
        ]);
        $members = array_values(array_filter((array) data_get($result, 'exact_matches.members', []), 'is_array'));
        $members = [...$members, ...array_values(array_filter((array) data_get($result, 'full_search.members', []), 'is_array'))];

        return ['members' => array_map($this->shapeMember(...), $members), 'count' => count($members)];
    }
}
