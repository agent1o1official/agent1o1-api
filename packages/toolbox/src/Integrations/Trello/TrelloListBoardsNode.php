<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Boards', 'Lists the boards the member can see.', ActionEffect::Read)]
class TrelloListBoardsNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'include_closed' => Field::advanced(Field::boolean('Include closed boards', null, false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $boards = $this->trello($run, $config, 'GET', '/members/me/boards', ['filter' => ($config['include_closed'] ?? false) ? 'all' : 'open', 'fields' => 'id,name,desc,url,closed,idOrganization']);

        return ['boards' => array_map(fn (array $board): array => ['id' => $board['id'] ?? null, 'name' => $board['name'] ?? null, 'description' => $board['desc'] ?? null, 'url' => $board['url'] ?? null, 'closed' => (bool) ($board['closed'] ?? false), 'workspace_id' => $board['idOrganization'] ?? null], array_values(array_filter($boards, 'is_array'))), 'count' => count($boards)];
    }
}
