<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Post Comment', 'Comments on a video as the connected account.', ActionEffect::Write)]
class YouTubePostCommentNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID or link', 'The ID from the video\'s link (watch?v=...), or the whole link.', 'dQw4w9WgXcQ')),
            'text' => Field::required(Field::textarea('Comment')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $videoId = $this->videoIdFromLink((string) $config['video_id']);

        $response = $this->youTubeClient($run, $config)->post('/commentThreads?part=snippet', [
            'snippet' => [
                'videoId' => $videoId,
                'topLevelComment' => ['snippet' => ['textOriginal' => $config['text']]],
            ],
        ]);

        $comment = (array) ($response['snippet']['topLevelComment']['snippet'] ?? []);

        return [
            'comment_id' => $response['id'] ?? null,
            'video_id' => $videoId,
            'text' => $comment['textDisplay'] ?? $config['text'],
            'published_at' => $comment['publishedAt'] ?? null,
        ];
    }
}
