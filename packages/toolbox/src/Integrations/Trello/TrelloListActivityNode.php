<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('List Board Activity', 'Lists what happened on a board, newest first: cards created, moved, commented on, archived. As a trigger it starts the flow for each event of the kind you pick.', ActionEffect::Read)]
#[Trigger('Trello: Board activity', 'Starts the flow when a card is created, moved, changed, archived, commented on and more on a board (pick which). Instant, with a check every few minutes.', itemsPath: 'activity', newestFirst: true)]
class TrelloListActivityNode extends AbstractTrelloNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'board_id' => Field::required($this->boardField()),
            'event' => Field::select('Event', ['all' => 'Anything', 'card_created' => 'Card created', 'card_moved' => 'Card moved to another list', 'card_updated' => 'Card changed', 'card_archived' => 'Card archived', 'comment_added' => 'Comment added', 'member_added' => 'Member added to a card', 'label_added' => 'Label added to a card', 'checklist_item_done' => 'Checklist item ticked'], null, 'card_created'),
            'since' => Field::advanced(Field::datetime('Since')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $filters = ['all' => 'all', 'card_created' => 'createCard', 'card_moved' => 'updateCard:idList', 'card_updated' => 'updateCard', 'card_archived' => 'updateCard:closed', 'comment_added' => 'commentCard', 'member_added' => 'addMemberToCard', 'label_added' => 'addLabelToCard', 'checklist_item_done' => 'updateCheckItemStateOnCard'];
        $event = (string) ($config['event'] ?? 'card_created');

        if (! isset($filters[$event])) {
            throw new InvalidArgumentException("\"{$event}\" is not a kind of board activity.");
        }

        $actions = $this->trello($run, $config, 'GET', '/boards/'.$this->id($config, 'board_id', 'The board').'/actions', [
            'filter' => $filters[$event],
            'since' => $this->date($config, 'since'),
            'limit' => $this->limit($config, 50),
            'memberCreator_fields' => 'fullName,username',
        ]);
        $items = array_map($this->shapeAction(...), array_values(array_filter($actions, 'is_array')));

        // Archiving and restoring are both a change of `closed`: keep the archiving.
        if ($event === 'card_archived') {
            $archived = array_flip(array_column(array_filter($actions, fn (mixed $action): bool => is_array($action) && data_get($action, 'data.card.closed') === true), 'id'));
            $items = array_values(array_filter($items, fn (array $item): bool => isset($archived[$item['id']])));
        }

        return ['activity' => $items, 'count' => count($items)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'since' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 1000];
    }
}
