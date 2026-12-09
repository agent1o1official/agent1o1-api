<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Archive Page', 'Moves a page or database item to the trash.', ActionEffect::Destructive)]
class NotionArchivePageNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'page' => Field::required(Field::dynamic('Page', 'notion.pages', 'Pick a page, or paste its link or id.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapePage($this->patch($run, '/pages/'.$this->id($config, 'page', 'The page'), $config, ['archived' => true]));
    }
}
