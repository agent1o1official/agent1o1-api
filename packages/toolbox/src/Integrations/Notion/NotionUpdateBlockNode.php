<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Block', 'Changes the text of a block, or ticks a to-do.', ActionEffect::Write)]
class NotionUpdateBlockNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'block' => Field::required(Field::text('Block', 'The id (or link) of the block.')),
            'text' => Field::textarea('Text', 'The new text. Leave empty to keep it.'),
            'checked' => Field::select('To-do state', ['keep' => 'Keep as it is', 'checked' => 'Checked', 'unchecked' => 'Unchecked'], 'Only for a to-do block.', 'keep'),
            'content' => Field::json('Content (JSON)', 'The block\'s content object for anything richer, e.g. {"paragraph": {"rich_text": []}}. Used instead of the text above.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $blockId = $this->id($config, 'block', 'The block');
        $payload = $this->jsonField($config, 'content', 'Content');

        if ($payload === []) {
            $type = (string) ($this->get($run, "/blocks/{$blockId}", $config)['type'] ?? '');
            $content = [];

            if (trim((string) ($config['text'] ?? '')) !== '') {
                $content['rich_text'] = $this->richText((string) $config['text']);
            }

            if ($type === 'to_do' && in_array($config['checked'] ?? 'keep', ['checked', 'unchecked'], true)) {
                $content['checked'] = $config['checked'] === 'checked';
            }

            if ($content === []) {
                throw new \InvalidArgumentException('Notion: give new text, a to-do state or content to change.');
            }

            $payload = [$type => $content];
        }

        return $this->shapeBlock($this->patch($run, "/blocks/{$blockId}", $config, $payload));
    }
}
