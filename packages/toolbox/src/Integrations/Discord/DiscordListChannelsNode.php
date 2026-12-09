<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Channels', 'Lists the channels of a server, in the order Discord shows them.', ActionEffect::Read)]
class DiscordListChannelsNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'channel_type' => Field::select('Kind', ['all' => 'All', 'text' => 'Text', 'voice' => 'Voice', 'category' => 'Categories', 'announcement' => 'Announcement', 'forum' => 'Forum', 'stage' => 'Stage'], null, 'all'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $type = (string) ($config['channel_type'] ?? 'all');
        $channels = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/channels"), 'is_array'));

        $channels = array_values(array_filter($channels, fn (array $channel): bool => $type === 'all' || $type === '' || $this->channelTypeName($channel['type'] ?? null) === $type));
        usort($channels, fn (array $a, array $b): int => ($a['position'] ?? 0) <=> ($b['position'] ?? 0));

        return ['channels' => array_map(fn (array $channel): array => $this->shapeChannel([...$channel, 'guild_id' => $guild]), $channels), 'count' => count($channels)];
    }
}
