<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('List Playlist Videos', 'Lists the videos in a playlist, or a channel\'s uploads. Cheap on quota: 1 unit per call.', ActionEffect::Read)]
#[Trigger('YouTube: New video', 'Starts the flow when a video is added to a playlist or a channel uploads one.', itemsPath: 'videos', pollMinutes: 15, newestFirst: true)]
class YouTubeListPlaylistVideosNode extends AbstractYouTubeNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'playlist_id' => Field::dynamic('Playlist', 'google_youtube.playlists', 'One of your playlists, or any playlist ID.', 'PLxxxxxxxxxxxxxxxx'),
            'channel_id' => Field::text('Or a channel\'s uploads', 'A channel ID such as UCxxxxxxxxxxxxxxxxxxxxxx. Used when no playlist is set.'),
            'max_results' => Field::integer('Max results', null, 25, 1, 50),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $playlistId = trim((string) ($config['playlist_id'] ?? ''));
        $channelId = trim((string) ($config['channel_id'] ?? ''));

        if ($playlistId === '' && $channelId === '') {
            throw new InvalidArgumentException('YouTube: choose a playlist or enter a channel ID.');
        }

        $response = $this->youTubeClient($run, $config)->get('/playlistItems', [
            'part' => 'snippet,contentDetails',
            'playlistId' => $playlistId !== '' ? $playlistId : $this->uploadsPlaylistId($channelId),
            'maxResults' => $config['max_results'] ?? 25,
        ]);

        return ['videos' => array_map(fn (array $item): array => $this->video($item), (array) ($response['items'] ?? []))];
    }

    /**
     * A video's id is its stable id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['video_id'] ?? '');
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 50];
    }
}
