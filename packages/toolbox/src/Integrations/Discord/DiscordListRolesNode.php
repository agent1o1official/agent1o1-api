<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Roles', 'Lists the roles of a server, highest first.', ActionEffect::Read)]
class DiscordListRolesNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $roles = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/roles"), 'is_array'));
        usort($roles, fn (array $a, array $b): int => ($b['position'] ?? 0) <=> ($a['position'] ?? 0));

        return ['roles' => array_map(fn (array $role): array => $this->shapeRole($role), $roles), 'count' => count($roles)];
    }
}
