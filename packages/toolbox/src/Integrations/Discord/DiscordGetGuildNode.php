<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Server', 'Gets a server\'s name, owner, member counts and settings.', ActionEffect::Read)]
class DiscordGetGuildNode extends AbstractDiscordNode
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
        $info = (array) $this->discord($run, $config, 'GET', "/guilds/{$guild}", query: ['with_counts' => 'true']);

        return [
            'id' => $info['id'] ?? null,
            'name' => $info['name'] ?? null,
            'description' => $info['description'] ?? null,
            'owner_id' => $info['owner_id'] ?? null,
            'member_count' => $info['approximate_member_count'] ?? null,
            'online_count' => $info['approximate_presence_count'] ?? null,
            'boost_level' => $info['premium_tier'] ?? 0,
            'boost_count' => $info['premium_subscription_count'] ?? 0,
            'preferred_locale' => $info['preferred_locale'] ?? null,
            'vanity_url' => $info['vanity_url_code'] ?? null,
            'created_at' => $this->snowflakeTime($info['id'] ?? null),
        ];
    }
}
