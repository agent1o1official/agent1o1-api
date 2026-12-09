<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Project', 'Creates a project.', ActionEffect::External)]
class ZohoProjectsCreateProjectNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Website relaunch')),
            'description' => Field::textarea('Description'),
            'owner_id' => Field::advanced($this->userField('Owner')),
            'start_date' => Field::advanced(Field::datetime('Start')),
            'end_date' => Field::advanced(Field::datetime('End')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $project = $this->projects($run, $config, 'POST', '/projects', [], array_filter([
            'name' => $this->requiredString($config, 'name', 'The name'),
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'owner' => $this->optionalId($config, 'owner_id', 'The owner'),
            'start_date' => $this->date($config, 'start_date'),
            'end_date' => $this->date($config, 'end_date'),
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeProject((array) ($project['projects'][0] ?? $project));
    }
}
