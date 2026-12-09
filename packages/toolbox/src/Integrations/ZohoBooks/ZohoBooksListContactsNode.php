<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Contacts', 'Lists customers and vendors, newest first, or finds one by email or name.', ActionEffect::Read)]
class ZohoBooksListContactsNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'type' => Field::select('Type', ['customer' => 'Customers', 'vendor' => 'Vendors'], null, 'customer'),
            'email' => Field::advanced(Field::text('Email')),
            'search' => Field::advanced(Field::text('Name contains')),
            'status' => Field::advanced(Field::select('Status', ['Status.Active' => 'Active', 'Status.Inactive' => 'Inactive', 'Status.All' => 'All'], null, 'Status.Active')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $contacts = $this->listAll($run, $config, '/contacts', 'contacts', array_filter([
            'contact_type' => ($config['type'] ?? 'customer') === 'vendor' ? 'vendor' : 'customer',
            'email' => filled($config['email'] ?? null) ? $this->email($config) : null,
            'contact_name_contains' => filled($config['search'] ?? null) ? trim((string) $config['search']) : null,
            'filter_by' => in_array($config['status'] ?? null, ['Status.Active', 'Status.Inactive', 'Status.All'], true) ? $config['status'] : 'Status.Active',
            'sort_column' => 'created_time',
            'sort_order' => 'D',
        ], fn (mixed $value): bool => $value !== null), $this->limit($config, 50));

        return ['contacts' => array_map($this->shapeContact(...), $contacts), 'count' => count($contacts)];
    }
}
