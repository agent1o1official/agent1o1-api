<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Video', 'Reads a video\'s title, length and view, like and comment counts.', ActionEffect::Read)]
class YouTubeGetVideoNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID or link', 'The ID from the video\'s link (watch?v=...), or the whole link.', 'dQw4w9WgXcQ')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->videoIdFromLink((string) $config['video_id']);

        $response = $this->youTubeClient($run, $config)->get('/videos', ['part' => 'snippet,contentDetails,statistics', 'id' => $id]);
        $video = $response['items'][0] ?? null;

        if (! is_array($video)) {
            throw new RuntimeException("YouTube: no video found with the ID \"{$id}\".");
        }

        return $this->video($video);
    }
}
