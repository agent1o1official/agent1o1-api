<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Comment', 'Adds a comment to a page, or replies in a discussion.', ActionEffect::External)]
class NotionCreateCommentNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'page' => Field::dynamic('Page', 'notion.pages', 'The page to comment on. Pick one, or paste its link or id.'),
            'discussion_id' => Field::advanced(Field::text('Discussion id', 'Reply in this discussion instead of starting a new comment on the page.')),
            'text' => Field::textarea('Comment'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        if (trim((string) ($config['text'] ?? '')) === '') {
            throw new \InvalidArgumentException('Notion: the comment cannot be empty.');
        }

        $target = filled($config['discussion_id'] ?? null)
            ? ['discussion_id' => $this->id($config, 'discussion_id', 'The discussion')]
            : ['parent' => ['page_id' => $this->id($config, 'page', 'The page')]];

        return $this->shapeComment($this->post($run, '/comments', $config, [...$target, 'rich_text' => $this->richText((string) $config['text'])]));
    }
}
