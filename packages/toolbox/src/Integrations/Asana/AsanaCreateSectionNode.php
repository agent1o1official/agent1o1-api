<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Section', 'Adds a section (column) to a project.', ActionEffect::Write)]
class AsanaCreateSectionNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'project_id' => Field::required($this->projectField()),
            'name' => Field::required(Field::text('Name', null, 'In review')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $section = (array) $this->asana($run, $config, 'POST', '/projects/'.$this->gid($config, 'project_id', 'The project').'/sections', [], ['name' => $this->requiredString($config, 'name', 'The name')])['data'];

        return ['id' => $section['gid'] ?? null, 'name' => $section['name'] ?? null];
    }
}
