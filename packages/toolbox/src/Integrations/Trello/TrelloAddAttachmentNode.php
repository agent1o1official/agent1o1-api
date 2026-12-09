<?php

namespace Agent1o1\Toolbox\Integrations\Trello;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Attach Link to Card', 'Attaches a web address to a card.', ActionEffect::Write)]
class TrelloAddAttachmentNode extends AbstractTrelloNode
{
    protected function configFields(): array
    {
        return [
            'card_id' => Field::required(Field::text('Card', 'The card id, from Create Card or List Cards.', '5f1c2b3a4d5e6f7a8b9c0d1e')),
            'url' => Field::required(Field::text('Link', null, 'https://example.com/brief.pdf')),
            'name' => Field::advanced(Field::text('Name')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->id($config, 'card_id', 'The card');
        $url = $this->requiredString($config, 'url', 'The link');

        if (! preg_match('~^https?://~i', $url)) {
            throw new InvalidArgumentException('The link must start with http:// or https://.');
        }

        $file = $this->trello($run, $config, 'POST', "/cards/{$id}/attachments", [], ['url' => $url, 'name' => filled($config['name'] ?? null) ? trim((string) $config['name']) : null]);

        return ['id' => $file['id'] ?? null, 'card_id' => $id, 'name' => $file['name'] ?? null, 'url' => $file['url'] ?? $url];
    }
}
