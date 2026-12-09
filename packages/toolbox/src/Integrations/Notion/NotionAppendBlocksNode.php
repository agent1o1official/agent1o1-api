<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Append Content', 'Adds text blocks to the end of a page (or after a given block).', ActionEffect::Write)]
class NotionAppendBlocksNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'page' => Field::required(Field::dynamic('Page or block', 'notion.pages', 'Pick a page, or paste the link or id of a page or block.')),
            'content' => Field::textarea('Content', 'Plain text. Every line becomes a block of the type below.'),
            'block_type' => Field::select('Block type', $this->blockTypeChoices(), default: 'paragraph'),
            'blocks' => Field::json('Blocks (JSON)', 'Notion block objects, used instead of the content above for anything richer (tables, images, columns).', 'array'),
            'after' => Field::advanced(Field::text('After block', 'The id of the block to add them after. Empty adds them at the end.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $blocks = $this->jsonField($config, 'blocks', 'Blocks');
        $type = (string) ($config['block_type'] ?? 'paragraph');

        if ($blocks === []) {
            $blocks = $this->blocksFromText((string) ($config['content'] ?? ''), array_key_exists($type, $this->blockTypeChoices()) ? $type : 'paragraph');
        }

        if ($blocks === []) {
            throw new \InvalidArgumentException('Notion: give some content or blocks to add.');
        }

        $parentId = $this->id($config, 'page', 'The page');
        $after = filled($config['after'] ?? null) ? $this->id($config, 'after', 'The block to add after') : null;

        $this->appendInChunks($run, $parentId, $config, array_values($blocks), $after);

        return ['parent_id' => $parentId, 'added' => count($blocks)];
    }
}
