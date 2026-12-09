<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Purchases', 'Lists recorded purchases, newest first. As a trigger it starts the flow for each new purchase.', ActionEffect::Read)]
#[Trigger('Kit: New purchase', 'Starts the flow when a purchase is recorded in Kit.', itemsPath: 'purchases', newestFirst: true)]
class KitListPurchasesNode extends AbstractKitNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $purchases = $this->listAll($run, $config, '/purchases', 'purchases', [], $this->limit($config, 50));

        return ['purchases' => array_map(fn (array $purchase): array => ['id' => $purchase['id'] ?? null, 'transaction_id' => $purchase['transaction_id'] ?? null, 'status' => $purchase['status'] ?? null, 'email' => $purchase['email_address'] ?? null, 'currency' => $purchase['currency'] ?? null, 'total' => $purchase['total'] ?? null, 'transaction_time' => $purchase['transaction_time'] ?? null, 'products' => array_values(array_map(fn (array $product): string => (string) ($product['name'] ?? ''), array_filter((array) ($purchase['products'] ?? []), 'is_array')))], $purchases), 'count' => count($purchases)];
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 200];
    }
}
