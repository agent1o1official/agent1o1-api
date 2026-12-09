<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Card', 'Changes a card\'s title, description, due date or whether it is done or archived. Only what is filled in changes.', ActionEffect::Write)]
class TrelloUpdateCardNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'name' => Field::text('Title'),
            'description' => Field::textarea('Description', 'Empty leaves it as it is.'),
            'due' => Field::advanced(Field::datetime('Due')),
            'due_complete' => Field::advanced(Field::select('Due date', ['unchanged' => 'Leave as it is', 'done' => 'Mark done', 'open' => 'Mark not done'], null, 'unchanged')),
            'archived' => Field::advanced(Field::select('Archive', ['unchanged' => 'Leave as it is', 'yes' => 'Archive', 'no' => 'Restore'], null, 'unchanged')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $done = (string) ($config['due_complete'] ?? 'unchanged');
        $archived = (string) ($config['archived'] ?? 'unchanged');
        $changes = [
            'name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null,
            'desc' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'due' => $this->date($config, 'due'),
            'dueComplete' => in_array($done, ['done', 'open'], true) ? $done === 'done' : null,
            'closed' => in_array($archived, ['yes', 'no'], true) ? $archived === 'yes' : null,
        ];

        if (array_filter($changes, fn (mixed $value): bool => $value !== null) === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeCard($this->trello($run, $config, 'PUT', "/cards/{$id}", [], $changes));
    }
}
