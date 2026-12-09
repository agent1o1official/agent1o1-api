<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Labels', 'Lists a board\'s labels.', ActionEffect::Read)]
class TrelloListLabelsNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $labels = $this->trello($run, $config, 'GET', '/boards/'.$this->id($config, 'board_id', 'The board').'/labels', ['limit' => 1000]);

        return ['labels' => array_map(fn (array $label): array => ['id' => $label['id'] ?? null, 'name' => $label['name'] ?? null, 'color' => $label['color'] ?? null], array_values(array_filter($labels, 'is_array'))), 'count' => count($labels)];
    }
}
