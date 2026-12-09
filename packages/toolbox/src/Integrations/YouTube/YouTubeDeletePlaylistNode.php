<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Playlist', 'Deletes a playlist. The videos in it are not deleted.', ActionEffect::Destructive)]
class YouTubeDeletePlaylistNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'playlist_id' => Field::required(Field::dynamic('Playlist', 'google_youtube.playlists', 'Pick one of your playlists, or map a playlist ID from an earlier step.', 'PLxxxxxxxxxxxxxxxx')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->youTubeClient($run, $config)->delete('/playlists?'.http_build_query(['id' => $config['playlist_id']]));

        return ['deleted' => true, 'playlist_id' => $config['playlist_id']];
    }
}
