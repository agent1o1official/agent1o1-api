<?php

namespace App\Nodes\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get User', 'Gets one person or bot by id.', ActionEffect::Read)]
class NotionGetUserNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'user' => Field::required(Field::dynamic('User', 'notion.users', 'Pick someone, or enter their id.')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeUser($this->get($run, '/users/'.$this->id($config, 'user', 'The user'), $config));
    }
}
