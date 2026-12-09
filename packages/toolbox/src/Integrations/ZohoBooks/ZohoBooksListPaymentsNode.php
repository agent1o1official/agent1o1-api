<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Payments', 'Lists the payments received from customers, newest first.', ActionEffect::Read)]
class ZohoBooksListPaymentsNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'customer_id' => Field::advanced($this->customerField()),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $payments = $this->listAll($run, $config, '/customerpayments', 'customerpayments', array_filter([
            'customer_id' => $this->optionalId($config, 'customer_id', 'The customer'),
            'sort_column' => 'created_time',
            'sort_order' => 'D',
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 50));

        return ['payments' => array_map($this->shapePayment(...), $payments), 'count' => count($payments)];
    }
}
