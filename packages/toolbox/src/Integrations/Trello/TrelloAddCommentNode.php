<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Comment', 'Comments on a card.', ActionEffect::External)]
class TrelloAddCommentNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'text' => Field::required(Field::textarea('Comment')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $comment = $this->trello($run, $config, 'POST', "/cards/{$id}/actions/comments", [], ['text' => $this->requiredString($config, 'text', 'The comment')]);

        return ['id' => $comment['id'] ?? null, 'card_id' => $id, 'text' => data_get($comment, 'data.text'), 'date' => $comment['date'] ?? null];
    }
}
