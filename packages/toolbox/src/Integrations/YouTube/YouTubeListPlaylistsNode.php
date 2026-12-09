<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Playlists', 'Lists your playlists, or the public playlists of any channel.', ActionEffect::Read)]
class YouTubeListPlaylistsNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::text('Channel ID', 'A channel ID such as UCxxxxxxxxxxxxxxxxxxxxxx. Leave empty for the connected account\'s own playlists.'),
            'max_results' => Field::integer('Max results', null, 25, 1, 50),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channelId = trim((string) ($config['channel_id'] ?? ''));

        $response = $this->youTubeClient($run, $config)->get('/playlists', [
            'part' => 'snippet,contentDetails,status',
            'mine' => $channelId === '' ? 'true' : null,
            'channelId' => $channelId !== '' ? $channelId : null,
            'maxResults' => $config['max_results'] ?? 25,
        ]);

        return ['playlists' => array_map(fn (array $item): array => $this->playlist($item), (array) ($response['items'] ?? []))];
    }
}
