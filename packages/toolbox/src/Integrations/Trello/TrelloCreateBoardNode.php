<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Board', 'Creates a board, with To Do, Doing and Done lists unless you turn that off.', ActionEffect::Write)]
class TrelloCreateBoardNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Website launch')),
            'description' => Field::textarea('Description'),
            'default_lists' => Field::advanced(Field::boolean('Add the default lists', 'To Do, Doing and Done.', true)),
            'workspace_id' => Field::advanced(Field::text('Workspace id', 'Empty uses the member\'s personal boards.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $board = $this->trello($run, $config, 'POST', '/boards', [
            'name' => $this->requiredString($config, 'name', 'The name'),
            'desc' => filled($config['description'] ?? null) ? trim((string) $config['description']) : null,
            'defaultLists' => (bool) ($config['default_lists'] ?? true),
            'idOrganization' => filled($config['workspace_id'] ?? null) ? $this->id($config, 'workspace_id', 'The workspace') : null,
        ]);

        return ['id' => $board['id'] ?? null, 'name' => $board['name'] ?? null, 'url' => $board['url'] ?? null];
    }
}
