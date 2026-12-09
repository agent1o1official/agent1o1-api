<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Remove Video from Playlist', 'Takes a video out of one of your playlists. The video itself is not deleted.', ActionEffect::Destructive)]
class YouTubeRemoveVideoFromPlaylistNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'playlist_id' => Field::required(Field::dynamic('Playlist', 'google_youtube.playlists', 'Pick one of your playlists, or map a playlist ID from an earlier step.', 'PLxxxxxxxxxxxxxxxx')),
            'video_id' => Field::required(Field::text('Video ID or link', 'The ID from the video\'s link (watch?v=...), or the whole link.', 'dQw4w9WgXcQ')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $videoId = $this->videoIdFromLink((string) $config['video_id']);

        $items = (array) ($this->youTubeClient($run, $config)->get('/playlistItems', [
            'part' => 'id',
            'playlistId' => $config['playlist_id'],
            'videoId' => $videoId,
            'maxResults' => 50,
        ])['items'] ?? []);

        if ($items === []) {
            throw new RuntimeException("YouTube: the video \"{$videoId}\" is not in that playlist.");
        }

        foreach ($items as $item) {
            $this->youTubeClient($run, $config)->delete('/playlistItems?'.http_build_query(['id' => $item['id']]));
        }

        return ['removed' => count($items), 'playlist_id' => $config['playlist_id'], 'video_id' => $videoId];
    }
}
