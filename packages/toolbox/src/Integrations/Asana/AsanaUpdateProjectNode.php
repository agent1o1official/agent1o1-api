<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Project', 'Renames a project, changes its description, or archives it. Only what is filled in changes.', ActionEffect::Write)]
class AsanaUpdateProjectNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'project_id' => Field::required($this->projectField()),
            'name' => Field::text('New name'),
            'notes' => Field::textarea('Description'),
            'archived' => Field::advanced(Field::select('Archive', ['unchanged' => 'Leave as it is', 'yes' => 'Archive', 'no' => 'Restore'], null, 'unchanged')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->gid($config, 'project_id', 'The project');
        $archived = (string) ($config['archived'] ?? 'unchanged');
        $changes = ['name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null, 'notes' => filled($config['notes'] ?? null) ? (string) $config['notes'] : null, 'archived' => in_array($archived, ['yes', 'no'], true) ? $archived === 'yes' : null];

        if (array_filter($changes, fn (mixed $value): bool => $value !== null) === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        $project = (array) $this->asana($run, $config, 'PUT', "/projects/{$id}", [], $changes)['data'];

        return ['id' => $project['gid'] ?? $id, 'name' => $project['name'] ?? null, 'archived' => (bool) ($project['archived'] ?? false)];
    }
}
