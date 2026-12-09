<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Videos', 'Searches YouTube for videos. Each search uses 100 of your daily YouTube quota units.', ActionEffect::Read)]
class YouTubeSearchVideosNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::text('Search for', null, 'laravel tutorial')),
            'channel_id' => Field::text('Only in channel', 'A channel ID such as UCxxxxxxxxxxxxxxxxxxxxxx. Leave empty to search all of YouTube.'),
            'order' => Field::select('Sort by', [
                'relevance' => 'Relevance',
                'date' => 'Newest first',
                'viewCount' => 'Most viewed',
                'rating' => 'Highest rated',
            ], null, 'relevance'),
            'published_after' => Field::datetime('Published after'),
            'max_results' => Field::integer('Max results', null, 10, 1, 50),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->youTubeClient($run, $config)->get('/search', [
            'part' => 'snippet',
            'type' => 'video',
            'q' => $config['query'],
            'channelId' => $config['channel_id'] ?? null,
            'order' => $config['order'] ?? 'relevance',
            'publishedAfter' => $config['published_after'] ?? null,
            'maxResults' => $config['max_results'] ?? 10,
        ]);

        return ['videos' => array_map(fn (array $item): array => $this->video($item), (array) ($response['items'] ?? []))];
    }
}
