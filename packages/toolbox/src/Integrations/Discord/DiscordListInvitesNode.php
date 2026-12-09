<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Invites', 'Lists the active invites of a server, with their uses.', ActionEffect::Read)]
class DiscordListInvitesNode extends AbstractDiscordNode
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
        $invites = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/invites"), 'is_array'));

        return ['invites' => array_map(fn (array $invite): array => [
            'code' => $invite['code'] ?? null,
            'url' => isset($invite['code']) ? 'https://discord.gg/'.$invite['code'] : null,
            'channel_id' => data_get($invite, 'channel.id'),
            'channel' => data_get($invite, 'channel.name'),
            'created_by' => data_get($invite, 'inviter.username'),
            'uses' => $invite['uses'] ?? 0,
            'max_uses' => $invite['max_uses'] ?? 0,
            'expires_at' => $invite['expires_at'] ?? null,
            'created_at' => $invite['created_at'] ?? null,
        ], $invites), 'count' => count($invites)];
    }
}
