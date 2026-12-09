<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Restore Page', 'Brings a page or database item back from the trash.', ActionEffect::Write)]
class NotionRestorePageNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'page' => Field::required(Field::text('Page', 'The link or id of the archived page.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapePage($this->patch($run, '/pages/'.$this->id($config, 'page', 'The page'), $config, ['archived' => false]));
    }
}
