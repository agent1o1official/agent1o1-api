<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Project', 'Creates a project for one or more teams, with a description, lead and dates.', ActionEffect::External)]
class LinearCreateProjectNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name')),
            'teams' => Field::required(Field::dynamic('Teams', 'linear.teams', 'The teams that work on it.', 'Engineering', multiple: true)),
            'description' => Field::textarea('Description', 'Markdown is supported.'),
            'lead' => Field::dynamic('Lead', 'linear.users', 'Who leads it. Pick someone, or give a name or email.', 'ada@acme.com'),
            'priority' => Field::select('Priority', ['urgent' => 'Urgent', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'none' => 'No priority']),
            'start_date' => Field::datetime('Start date'),
            'target_date' => Field::datetime('Target date'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $teamIds = array_values(array_filter(array_map(fn (string $team): ?string => $this->resolveId($run, $config, 'team', $team), $this->csv($config['teams'] ?? null))));

        if ($teamIds === []) {
            throw new InvalidArgumentException('Pick at least one team.');
        }

        $input = array_filter([
            'name' => $this->requiredString($config, 'name', 'The name'),
            'teamIds' => $teamIds,
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'leadId' => $this->resolveId($run, $config, 'user', $config['lead'] ?? null),
            'priority' => $this->priority($config['priority'] ?? null),
            'startDate' => $this->date($config['start_date'] ?? null, 'The start date'),
            'targetDate' => $this->date($config['target_date'] ?? null, 'The target date'),
        ], fn (mixed $value): bool => $value !== null);

        $data = $this->graphql($run, $config, 'mutation($input: ProjectCreateInput!) { projectCreate(input: $input) { success project { '.self::PROJECT_FIELDS.' } } }', ['input' => $input]);
        $this->assertSucceeded($data, 'projectCreate', 'create the project');

        return $this->shapeProject((array) data_get($data, 'projectCreate.project'));
    }
}
