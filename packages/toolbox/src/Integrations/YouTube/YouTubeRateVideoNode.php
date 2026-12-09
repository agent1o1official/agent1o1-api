<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Rate Video', 'Likes or dislikes a video as the connected account, or removes the rating.', ActionEffect::Write)]
class YouTubeRateVideoNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID or link', 'The ID from the video\'s link (watch?v=...), or the whole link.', 'dQw4w9WgXcQ')),
            'rating' => Field::required(Field::select('Rating', ['like' => 'Like', 'dislike' => 'Dislike', 'none' => 'Remove my rating'], null, 'like')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $videoId = $this->videoIdFromLink((string) $config['video_id']);

        $this->youTubeClient($run, $config)->post('/videos/rate?'.http_build_query(['id' => $videoId, 'rating' => $config['rating']]), []);

        return ['video_id' => $videoId, 'rating' => $config['rating']];
    }
}
