<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Playlist', 'Creates a playlist on the connected account\'s channel.', ActionEffect::Write)]
class YouTubeCreatePlaylistNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('Title', null, 'Launch videos')),
            'description' => Field::textarea('Description'),
            'privacy' => $this->privacyField('private'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->youTubeClient($run, $config)->post('/playlists?part=snippet,status', [
            'snippet' => array_filter([
                'title' => $config['title'],
                'description' => trim((string) ($config['description'] ?? '')) ?: null,
            ]),
            'status' => ['privacyStatus' => $config['privacy'] ?? 'private'],
        ]);

        return $this->playlist($response);
    }
}
