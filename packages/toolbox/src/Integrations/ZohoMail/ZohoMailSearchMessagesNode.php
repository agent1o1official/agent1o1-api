<?php

namespace Agent1o1\Toolbox\Integrations\ZohoMail;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Search Messages', 'Finds messages by sender, subject or words in the text.', ActionEffect::Read)]
class ZohoMailSearchMessagesNode extends AbstractZohoMailNode
{
    protected function configFields(): array
    {
        return [
            'from' => Field::text('From contains'),
            'subject' => Field::text('Subject contains'),
            'text' => Field::advanced(Field::text('Anywhere in the message')),
            'limit' => Field::integer('Max results', null, 25, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $parts = array_filter([
            filled($config['from'] ?? null) ? 'from:'.trim((string) $config['from']) : null,
            filled($config['subject'] ?? null) ? 'subject:'.trim((string) $config['subject']) : null,
            filled($config['text'] ?? null) ? 'content:'.trim((string) $config['text']) : null,
        ]);

        if ($parts === []) {
            throw new InvalidArgumentException('Give at least one thing to search by.');
        }

        $messages = $this->listAll($run, $config, '/messages/search', ['searchKey' => implode('::', $parts)], $this->limit($config, 25, 200));

        return ['messages' => array_map($this->shapeMessage(...), $messages), 'count' => count($messages)];
    }
}
