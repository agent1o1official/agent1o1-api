<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Board Members', 'Lists the people on a board.', ActionEffect::Read)]
class TrelloListMembersNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $members = $this->trello($run, $config, 'GET', '/boards/'.$this->id($config, 'board_id', 'The board').'/members', ['fields' => 'id,fullName,username']);

        return ['members' => array_map(fn (array $member): array => ['id' => $member['id'] ?? null, 'name' => $member['fullName'] ?? null, 'username' => $member['username'] ?? null], array_values(array_filter($members, 'is_array'))), 'count' => count($members)];
    }
}
