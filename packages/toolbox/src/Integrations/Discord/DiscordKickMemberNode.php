<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Kick Member', 'Removes a person from a server. They can join again with an invite.', ActionEffect::Destructive)]
class DiscordKickMemberNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'user_id' => Field::required(Field::text('Person', 'Their id.', '123456789012345678')),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $user = $this->id($config, 'user_id', 'The person');

        $this->discord($run, $config, 'DELETE', "/guilds/{$guild}/members/{$user}", reason: $config['reason'] ?? null);

        return ['kicked' => true, 'guild' => $guild, 'user_id' => $user];
    }
}
