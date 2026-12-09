<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Database', 'Gets a database with its columns and their choices.', ActionEffect::Read)]
class NotionGetDatabaseNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'database' => Field::required(Field::dynamic('Database', 'notion.databases', 'Pick a database, or paste its link or id.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeDatabase($this->get($run, '/databases/'.$this->id($config, 'database', 'The database'), $config));
    }
}
