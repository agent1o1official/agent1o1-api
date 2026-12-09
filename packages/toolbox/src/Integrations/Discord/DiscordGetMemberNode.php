<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Member', 'Gets a person\'s nickname, roles and join date in a server.', ActionEffect::Read)]
class DiscordGetMemberNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'user_id' => Field::required(Field::text('Person', 'Their id.', '123456789012345678')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $user = $this->id($config, 'user_id', 'The person');

        return $this->shapeMember((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/members/{$user}"));
    }
}
