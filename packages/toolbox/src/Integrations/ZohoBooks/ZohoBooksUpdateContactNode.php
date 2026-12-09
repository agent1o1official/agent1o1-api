<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Contact', 'Changes a customer or vendor. Only what is filled in changes.', ActionEffect::Write)]
class ZohoBooksUpdateContactNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'contact_id' => Field::required(Field::text('Contact id', 'An id from a previous step (a long number).')),
            'name' => Field::text('Name'),
            'company' => Field::text('Company'),
            'notes' => Field::advanced(Field::textarea('Notes')),
            'custom_fields' => Field::advanced(Field::json('Custom fields (JSON)', 'A list of label/value pairs, e.g. [{"customfield_id": "460000000012345", "value": "Gold"}].')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'contact_id', 'The contact');
        $body = array_filter([
            'contact_name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null,
            'company_name' => filled($config['company'] ?? null) ? trim((string) $config['company']) : null,
            'notes' => filled($config['notes'] ?? null) ? (string) $config['notes'] : null,
            'custom_fields' => $this->customFieldList($config) ?: null,
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeContact((array) ($this->books($run, $config, 'PUT', "/contacts/{$id}", [], $body)['contact'] ?? []));
    }
}
