<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Person', 'Changes a person. Only what is filled in changes.', ActionEffect::Write)]
class PipedriveUpdatePersonNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Person id', 'The id from a previous step (a number).')),
            'name' => Field::text('Name', null, 'Ada Lovelace'),
            'emails' => Field::emails('Emails', 'The first is the main one.'),
            'phones' => Field::advanced(Field::list('Phones', 'One number per row; the first is the main one.')),
            'org_id' => Field::advanced(Field::text('Organization id', 'A number, from a previous step.')),
            'owner_id' => $this->userField(),
            'custom_fields' => $this->customFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The person');
        $body = array_filter([
            'name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null,
            'email' => $this->contactList($config, 'emails', true),
            'phone' => $this->contactList($config, 'phones', false),
            'org_id' => $this->optionalId($config, 'org_id', 'The organization'),
            'owner_id' => $this->optionalId($config, 'owner_id', 'The owner'),
            ...$this->customFields($config),
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeRecord((array) ($this->pipedrive($run, $config, 'PUT', "/persons/{$id}", [], $body)['data'] ?? []));
    }
}
