<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Role to Member', 'Gives a person a role. The bot\'s own role must be above it.', ActionEffect::Write)]
class DiscordAddRoleNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'user_id' => Field::required(Field::text('Person', 'Their id.', '123456789012345678')),
            'role_id' => Field::required(Field::dynamic('Role', 'discord.roles', 'Pick a role, or map its id.', 'Moderator', dependsOn: ['guild'])),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $user = $this->id($config, 'user_id', 'The person');
        $role = $this->id($config, 'role_id', 'The role');

        $this->discord($run, $config, 'PUT', "/guilds/{$guild}/members/{$user}/roles/{$role}", reason: $config['reason'] ?? null);

        return ['added' => true, 'guild' => $guild, 'user_id' => $user, 'role_id' => $role];
    }
}
