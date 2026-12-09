<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Rename, Move or Archive List', 'Renames a list, moves it, or archives it. Only what is filled in changes.', ActionEffect::Write)]
class TrelloUpdateListNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'board_id' => $this->boardField(),
            'list_id' => Field::required($this->listField()),
            'name' => Field::text('New name'),
            'position' => Field::advanced(Field::text('Position', 'top, bottom, or a number. Empty is the bottom.', 'top')),
            'archived' => Field::advanced(Field::select('Archive', ['unchanged' => 'Leave as it is', 'yes' => 'Archive', 'no' => 'Restore'], null, 'unchanged')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $archived = (string) ($config['archived'] ?? 'unchanged');
        $changes = ['name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null, 'pos' => $this->position($config), 'closed' => in_array($archived, ['yes', 'no'], true) ? $archived === 'yes' : null];

        if (array_filter($changes, fn (mixed $value): bool => $value !== null) === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        $list = $this->trello($run, $config, 'PUT', '/lists/'.$this->id($config, 'list_id', 'The list'), [], $changes);

        return ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'archived' => (bool) ($list['closed'] ?? false)];
    }
}
