<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Run SOQL Query', 'Runs a SOQL query and returns the records it finds, following the pages up to the limit.', ActionEffect::Read)]
class SalesforceRunQueryNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::textarea('SOQL query', 'e.g. SELECT Id, Name FROM Account WHERE Industry = \'Retail\' ORDER BY CreatedDate DESC. Reading only; Salesforce refuses anything else.')),
            'limit' => Field::integer('Max results', null, 100, 1, 2000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $soql = $this->requiredString($config, 'query', 'The query');

        if (! preg_match('/^\s*SELECT\s/i', $soql)) {
            throw new InvalidArgumentException('The query must start with SELECT.');
        }

        $records = $this->query($run, $config, $soql, $this->limit($config, 100));

        return ['records' => array_map($this->shapeRecord(...), $records), 'count' => count($records)];
    }
}
