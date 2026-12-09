<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Customers', 'Finds customers with Stripe\'s search syntax, such as email:\'ada@example.com\' or name~\'ada\'. New customers can take about a minute to show up.', ActionEffect::Read)]
class StripeSearchCustomersNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::text('Query', 'Stripe search syntax: field:\'value\' for an exact match, field~\'part\' for a part of it, joined with AND or OR.', "email:'ada@example.com'")),
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = $this->requiredString($config, 'query', 'The query');
        $limit = $this->limit($config);
        $customers = [];
        $page = null;

        do {
            $result = $this->stripe($run, $config, 'GET', '/customers/search', ['query' => $query, 'limit' => min(self::PAGE, $limit - count($customers)), 'page' => $page]);
            array_push($customers, ...array_values(array_filter((array) ($result['data'] ?? []), 'is_array')));
            $page = $result['next_page'] ?? null;
            $more = (bool) ($result['has_more'] ?? false);
        } while ($more && is_string($page) && count($customers) < $limit);

        return ['customers' => array_slice($customers, 0, $limit), 'count' => min(count($customers), $limit), 'has_more' => $more || count($customers) > $limit];
    }
}
