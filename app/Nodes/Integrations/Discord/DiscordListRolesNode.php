<?php

namespace App\Nodes\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Roles', 'Lists the roles of a server, highest first.', ActionEffect::Read)]
class DiscordListRolesNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $roles = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/roles"), 'is_array'));
        usort($roles, fn (array $a, array $b): int => ($b['position'] ?? 0) <=> ($a['position'] ?? 0));

        return ['roles' => array_map(fn (array $role): array => $this->shapeRole($role), $roles), 'count' => count($roles)];
    }
}
