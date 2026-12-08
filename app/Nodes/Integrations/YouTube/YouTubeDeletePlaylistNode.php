<?php

namespace App\Nodes\Integrations\YouTube;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Playlist', 'Deletes a playlist. The videos in it are not deleted.', ActionEffect::Destructive)]
class YouTubeDeletePlaylistNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'playlist_id' => Field::required(Field::dynamic('Playlist', 'google_youtube.playlists', 'Pick one of your playlists, or map a playlist ID from an earlier step.', 'PLxxxxxxxxxxxxxxxx')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $this->delete($run, '/playlists?'.http_build_query(['id' => $config['playlist_id']]), $config);

        return ['deleted' => true, 'playlist_id' => $config['playlist_id']];
    }
}
