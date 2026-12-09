<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Card', 'Reads a card with its labels, checklists and attachment count.', ActionEffect::Read)]
class TrelloGetCardNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $card = $this->trello($run, $config, 'GET', '/cards/'.$this->id($config, 'card_id', 'The card'), ['checklists' => 'all', 'attachments' => 'true', 'attachment_fields' => 'name,url']);

        return [
            ...$this->shapeCard($card),
            'attachments' => array_values(array_map(fn (array $file): array => ['name' => $file['name'] ?? null, 'url' => $file['url'] ?? null], array_filter((array) ($card['attachments'] ?? []), 'is_array'))),
            'checklists' => array_values(array_map(fn (array $list): array => ['id' => $list['id'] ?? null, 'name' => $list['name'] ?? null, 'items' => array_values(array_map(fn (array $item): array => ['id' => $item['id'] ?? null, 'name' => $item['name'] ?? null, 'done' => ($item['state'] ?? '') === 'complete'], array_filter((array) ($list['checkItems'] ?? []), 'is_array')))], array_filter((array) ($card['checklists'] ?? []), 'is_array'))),
        ];
    }
}
