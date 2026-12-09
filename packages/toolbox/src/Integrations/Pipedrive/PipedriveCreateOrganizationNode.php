<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Organization', 'Creates a organization.', ActionEffect::External)]
class PipedriveCreateOrganizationNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Acme Inc.')),
            'address' => Field::advanced(Field::text('Address')),
            'owner_id' => $this->userField(),
            'custom_fields' => $this->customFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $body = [
            'name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null,
            'address' => filled($config['address'] ?? null) ? trim((string) $config['address']) : null,
            'owner_id' => $this->optionalId($config, 'owner_id', 'The owner'),
            ...$this->customFields($config),
        ];
        $created = (array) ($this->pipedrive($run, $config, 'POST', '/organizations', [], $body)['data'] ?? []);

        return $this->shapeRecord($created);
    }
}
