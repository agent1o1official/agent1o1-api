<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Bug', 'Reports a bug (issue) in a project.', ActionEffect::External)]
class ZohoProjectsCreateBugNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::required($this->projectField()),
            'title' => Field::required(Field::text('Title', null, 'Checkout fails on Safari')),
            'description' => Field::textarea('Description'),
            'assignee_id' => Field::advanced($this->userField()),
            'due_date' => Field::advanced(Field::datetime('Due')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $project = $this->numericId($config, 'project_id', 'The project');

        $bug = $this->projects($run, $config, 'POST', "/projects/{$project}/issues", [], array_filter([
            'title' => $this->requiredString($config, 'title', 'The title'),
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'assignee' => $this->optionalId($config, 'assignee_id', 'The assignee'),
            'due_date' => $this->date($config, 'due_date'),
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeBug((array) ($bug['issues'][0] ?? $bug));
    }
}
