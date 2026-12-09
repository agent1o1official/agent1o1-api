<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Label', 'Adds a label to a board.', ActionEffect::Write)]
class TrelloCreateLabelNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'name' => Field::required(Field::text('Name', null, 'Urgent')),
            'color' => Field::select('Colour', ['yellow' => 'Yellow', 'purple' => 'Purple', 'blue' => 'Blue', 'red' => 'Red', 'green' => 'Green', 'orange' => 'Orange', 'black' => 'Black', 'sky' => 'Sky', 'pink' => 'Pink', 'lime' => 'Lime'], null, 'red'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $color = (string) ($config['color'] ?? 'red');

        if (! in_array($color, ['yellow', 'purple', 'blue', 'red', 'green', 'orange', 'black', 'sky', 'pink', 'lime'], true)) {
            throw new InvalidArgumentException("\"{$color}\" is not a Trello label colour.");
        }

        $label = $this->trello($run, $config, 'POST', '/labels', [], ['name' => $this->requiredString($config, 'name', 'The name'), 'color' => $color, 'idBoard' => $this->id($config, 'board_id', 'The board')]);

        return ['id' => $label['id'] ?? null, 'name' => $label['name'] ?? null, 'color' => $label['color'] ?? $color];
    }
}
