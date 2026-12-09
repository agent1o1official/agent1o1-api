<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Sections', 'Lists the sections (columns) of a project.', ActionEffect::Read)]
class AsanaListSectionsNode extends AbstractAsanaNode
{
    protected function configFields(): array
    {
        return [
            'workspace_id' => $this->workspaceField(),
            'project_id' => Field::required($this->projectField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $sections = $this->listAll($run, $config, '/projects/'.$this->gid($config, 'project_id', 'The project').'/sections', ['opt_fields' => 'name'], 100);

        return ['sections' => array_map(fn (array $section): array => ['id' => $section['gid'] ?? null, 'name' => $section['name'] ?? null], $sections), 'count' => count($sections)];
    }
}
