<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Run COQL Query', 'Runs a COQL query (Zoho\'s SQL-like language) and returns the records it finds. Without a LIMIT it follows the pages up to the limit.', ActionEffect::Read)]
class ZohoRunCoqlNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::textarea('COQL query', 'e.g. select id, Last_Name from Contacts where Email like \'%@acme.com\'. Reading only; a WHERE is required by Zoho.')),
            'limit' => Field::integer('Max results', null, 100, 1, 2000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $select = $this->requiredString($config, 'query', 'The query');

        if (! preg_match('/^\s*select\s/i', $select)) {
            throw new InvalidArgumentException('The query must start with select.');
        }

        $limit = $this->limit($config, 100);
        $records = preg_match('/\blimit\b/i', $select) === 1
            ? array_values(array_filter((array) ($this->zoho($run, $config, 'POST', '/coql', [], ['select_query' => $select])['data'] ?? []), 'is_array'))
            : $this->coql($run, $config, $select, $limit);

        return ['records' => array_map($this->shapeRecord(...), $records), 'count' => count($records)];
    }
}
