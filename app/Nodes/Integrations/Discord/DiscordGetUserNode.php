<?php

namespace App\Nodes\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get User', 'Gets a Discord account\'s username, display name and avatar from its id.', ActionEffect::Read)]
class DiscordGetUserNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'user_id' => Field::required(Field::text('Person', 'Their id.', '123456789012345678')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeUser((array) $this->discord($run, $config, 'GET', '/users/'.$this->id($config, 'user_id', 'The person')));
    }
}
