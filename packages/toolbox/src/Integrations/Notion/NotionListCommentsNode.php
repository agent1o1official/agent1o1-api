<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the open comments on a page or block, oldest first.', ActionEffect::Read)]
class NotionListCommentsNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'page' => Field::required(Field::dynamic('Page or block', 'notion.pages', 'Pick a page, or paste the link or id of a page or block.')),
            'limit' => Field::integer('Limit', 'The most comments to return (up to 500).', 100, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comments = array_map($this->shapeComment(...), $this->list($run, 'get', '/comments', $config, ['block_id' => $this->id($config, 'page', 'The page')], max(1, min(500, (int) ($config['limit'] ?? 100)))));

        return ['comments' => $comments, 'count' => count($comments)];
    }
}
