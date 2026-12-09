<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Role', 'Deletes a role from a server.', ActionEffect::Destructive)]
class DiscordDeleteRoleNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'role_id' => Field::required(Field::dynamic('Role', 'discord.roles', 'Pick a role, or map its id.', 'Moderator', dependsOn: ['guild'])),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $role = $this->id($config, 'role_id', 'The role');

        $this->discord($run, $config, 'DELETE', "/guilds/{$guild}/roles/{$role}", reason: $config['reason'] ?? null);

        return ['deleted' => true, 'guild' => $guild, 'role_id' => $role];
    }
}
