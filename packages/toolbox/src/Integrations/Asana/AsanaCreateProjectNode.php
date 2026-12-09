<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Project', 'Creates a project. In an organisation Asana also needs the team.', ActionEffect::Write)]
class AsanaCreateProjectNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'name' => Field::required(Field::text('Name', null, 'Website launch')),
            'notes' => Field::textarea('Description'),
            'team_id' => Field::advanced(Field::text('Team id', 'Required in an organisation workspace.')),
            'view' => Field::advanced(Field::select('Layout', ['list' => 'List', 'board' => 'Board', 'calendar' => 'Calendar', 'timeline' => 'Timeline'], null, 'list')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $view = in_array($config['view'] ?? 'list', ['list', 'board', 'calendar', 'timeline'], true) ? ($config['view'] ?? 'list') : 'list';
        $project = (array) $this->asana($run, $config, 'POST', '/projects', [], [
            'name' => $this->requiredString($config, 'name', 'The name'),
            'workspace' => $this->workspace($run, $config),
            'team' => filled($config['team_id'] ?? null) ? $this->gid($config, 'team_id', 'The team') : null,
            'notes' => filled($config['notes'] ?? null) ? (string) $config['notes'] : null,
            'default_view' => $view,
        ])['data'];

        return ['id' => $project['gid'] ?? null, 'name' => $project['name'] ?? null, 'url' => $project['permalink_url'] ?? null];
    }
}
