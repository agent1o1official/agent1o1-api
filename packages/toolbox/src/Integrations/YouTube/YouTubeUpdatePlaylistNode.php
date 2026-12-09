<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Update Playlist', 'Changes a playlist\'s title, description or visibility. Anything left empty stays as it is.', ActionEffect::Write)]
class YouTubeUpdatePlaylistNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'playlist_id' => Field::required(Field::dynamic('Playlist', 'google_youtube.playlists', 'Pick one of your playlists, or map a playlist ID from an earlier step.', 'PLxxxxxxxxxxxxxxxx')),
            'title' => Field::text('New title'),
            'description' => Field::textarea('New description'),
            'privacy' => $this->privacyField(null, 'Leave empty to keep the current visibility.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = trim((string) $config['playlist_id']);

        $existing = $this->youTubeClient($run, $config)->get('/playlists', ['part' => 'snippet,status', 'id' => $id])['items'][0] ?? null;

        if (! is_array($existing)) {
            throw new RuntimeException("YouTube: no playlist found with the ID \"{$id}\".");
        }

        $title = trim((string) ($config['title'] ?? ''));
        $description = trim((string) ($config['description'] ?? ''));
        $privacy = trim((string) ($config['privacy'] ?? ''));

        $response = $this->youTubeClient($run, $config)->put('/playlists?part=snippet,status', [
            'id' => $id,
            'snippet' => [
                'title' => $title !== '' ? $title : ($existing['snippet']['title'] ?? ''),
                'description' => $description !== '' ? $description : ($existing['snippet']['description'] ?? ''),
            ],
            'status' => ['privacyStatus' => $privacy !== '' ? $privacy : ($existing['status']['privacyStatus'] ?? 'private')],
        ]);

        return $this->playlist($response);
    }
}
