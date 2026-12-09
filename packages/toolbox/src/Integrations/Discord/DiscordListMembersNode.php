<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Members', 'Lists the members of a server (needs the bot\'s "Server Members" intent switched on in the Developer Portal).', ActionEffect::Read)]
class DiscordListMembersNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'after' => Field::advanced(Field::text('After person', 'Continue after this person\'s id, to read the next page.')),
            'limit' => Field::integer('Max results', null, 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $members = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/members", query: ['limit' => $this->limit($config, 100, 1000), 'after' => $this->id($config, 'after', 'The person', required: false)]), 'is_array'));

        return ['members' => array_map(fn (array $member): array => $this->shapeMember($member), $members), 'count' => count($members), 'last_id' => data_get(end($members) ?: [], 'user.id')];
    }
}
