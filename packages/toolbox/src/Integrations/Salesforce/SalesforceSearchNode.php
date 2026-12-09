<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Records', 'Searches words across leads, contacts, accounts and opportunities (SOSL).', ActionEffect::Read)]
class SalesforceSearchNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'term' => Field::required(Field::text('Search', 'Words to find in any text field.', 'acme')),
            'objects' => Field::list('In objects', 'API names, one per row. Empty searches Lead, Contact, Account and Opportunity.', 'Contact'),
            'limit' => Field::integer('Max results per object', null, 10, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $term = $this->requiredString($config, 'term', 'The search');
        $objects = array_values(array_unique(array_map(fn (mixed $name): string => $this->apiName((string) $name), array_filter((array) ($config['objects'] ?? []), fn (mixed $name): bool => trim((string) $name) !== ''))));
        $objects = $objects === [] ? ['Lead', 'Contact', 'Account', 'Opportunity'] : $objects;
        $limit = $this->limit($config, 10, 200);
        $escaped = preg_replace('/([\\?&|!{}\[\]()^~*:"\'+\-])/', '\\\\$1', $term);
        $sosl = 'FIND {'.$escaped.'} IN ALL FIELDS RETURNING '.implode(', ', array_map(fn (string $object): string => $object.'('.implode(',', array_slice(self::OBJECTS[$object] ?? ['Id', 'Name'], 0, 6)).' LIMIT '.$limit.')', $objects));

        $found = array_values(array_filter((array) ($this->salesforce($run, $config, 'GET', '/search', ['q' => $sosl])['searchRecords'] ?? []), 'is_array'));

        return ['records' => array_map($this->shapeRecord(...), $found), 'count' => count($found)];
    }
}
