<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List New Comments', 'Lists the open comments on a page, oldest first.', ActionEffect::Read)]
#[Trigger('Notion: New comment', 'Starts the flow when someone comments on the page. The connection needs Notion\'s "read comments" permission.', itemsPath: 'comments')]
class NotionListNewCommentsNode extends AbstractNotionNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'page' => Field::required(Field::dynamic('Page', 'notion.pages', 'The page to watch. Pick one, or paste its link or id.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comments = array_map($this->shapeComment(...), $this->list($run, 'get', '/comments', $config, ['block_id' => $this->id($config, 'page', 'The page')], 200));

        return ['comments' => $comments];
    }

    /**
     * Notion lists comments oldest first, so the newest are at the end: a poll
     * looks at the first items it is given, so give it the last ones.
     */
    public function triggerItems(array $output, array $config): array
    {
        $comments = array_values(array_filter((array) ($output['comments'] ?? []), 'is_array'));

        return array_slice($comments, -max(1, (int) config('triggers.poll_max_items')));
    }
}
