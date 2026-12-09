<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Channel', 'Reads a channel\'s details and subscriber, video and view counts. Leave it empty for your own channel.', ActionEffect::Read)]
class YouTubeGetChannelNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::text('Channel ID or @handle', 'Leave empty to use the connected account\'s own channel.', '@YouTubeCreators'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = trim((string) ($config['channel'] ?? ''));

        $response = $this->youTubeClient($run, $config)->get('/channels', [
            'part' => 'snippet,statistics,contentDetails',
            'mine' => $channel === '' ? 'true' : null,
            'forHandle' => str_starts_with($channel, '@') ? $channel : null,
            'id' => $channel !== '' && ! str_starts_with($channel, '@') ? $channel : null,
        ]);

        $item = $response['items'][0] ?? null;

        if (! is_array($item)) {
            throw new RuntimeException('YouTube: no channel found.');
        }

        return array_filter([
            'channel_id' => $item['id'] ?? null,
            'title' => $item['snippet']['title'] ?? null,
            'description' => $item['snippet']['description'] ?? null,
            'handle' => $item['snippet']['customUrl'] ?? null,
            'created_at' => $item['snippet']['publishedAt'] ?? null,
            'thumbnail' => $item['snippet']['thumbnails']['high']['url'] ?? null,
            'subscribers' => isset($item['statistics']['subscriberCount']) ? (int) $item['statistics']['subscriberCount'] : null,
            'videos' => isset($item['statistics']['videoCount']) ? (int) $item['statistics']['videoCount'] : null,
            'views' => isset($item['statistics']['viewCount']) ? (int) $item['statistics']['viewCount'] : null,
            'uploads_playlist_id' => $item['contentDetails']['relatedPlaylists']['uploads'] ?? null,
            'url' => isset($item['id']) ? 'https://www.youtube.com/channel/'.$item['id'] : null,
        ], fn (mixed $value): bool => $value !== null);
    }
}
