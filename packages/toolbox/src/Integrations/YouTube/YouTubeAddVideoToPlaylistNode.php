<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Video to Playlist', 'Adds a video to one of your playlists.', ActionEffect::Write)]
class YouTubeAddVideoToPlaylistNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'playlist_id' => Field::required(Field::dynamic('Playlist', 'google_youtube.playlists', 'Pick one of your playlists, or map a playlist ID from an earlier step.', 'PLxxxxxxxxxxxxxxxx')),
            'video_id' => Field::required(Field::text('Video ID or link', 'The ID from the video\'s link (watch?v=...), or the whole link.', 'dQw4w9WgXcQ')),
            'position' => Field::integer('Position', 'Where in the playlist, starting at 0. Leave empty to add it at the end.', null, 0),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $videoId = $this->videoIdFromLink((string) $config['video_id']);
        $position = $config['position'] ?? null;

        $response = $this->youTubeClient($run, $config)->post('/playlistItems?part=snippet', [
            'snippet' => array_filter([
                'playlistId' => $config['playlist_id'],
                'resourceId' => ['kind' => 'youtube#video', 'videoId' => $videoId],
                'position' => $position === null || $position === '' ? null : (int) $position,
            ], fn (mixed $value): bool => $value !== null),
        ]);

        return [
            'playlist_item_id' => $response['id'] ?? null,
            'playlist_id' => $config['playlist_id'],
            'video_id' => $videoId,
            'position' => $response['snippet']['position'] ?? null,
        ];
    }
}
