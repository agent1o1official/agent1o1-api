<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Milestone', 'Adds a milestone to a project.', ActionEffect::External)]
class ZohoProjectsCreateMilestoneNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::required($this->projectField()),
            'name' => Field::required(Field::text('Name', null, 'Beta release')),
            'start_date' => Field::datetime('Start', 'Empty is the end date.'),
            'end_date' => Field::required(Field::datetime('End')),
            'owner_id' => Field::advanced($this->userField('Owner')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $project = $this->numericId($config, 'project_id', 'The project');
        $end = $this->date($config, 'end_date') ?? throw new InvalidArgumentException('The end date is required.');

        $milestone = $this->projects($run, $config, 'POST', "/projects/{$project}/milestones", [], array_filter([
            'name' => $this->requiredString($config, 'name', 'The name'),
            'start_date' => $this->date($config, 'start_date') ?? $end,
            'end_date' => $end,
            'owner' => $this->optionalId($config, 'owner_id', 'The owner'),
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeMilestone((array) ($milestone['milestones'][0] ?? $milestone));
    }
}
