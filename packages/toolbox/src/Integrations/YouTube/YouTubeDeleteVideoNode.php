<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Video', 'Permanently deletes a video from the connected account\'s channel.', ActionEffect::Destructive)]
class YouTubeDeleteVideoNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID or link', 'A video on the connected account\'s channel.', 'dQw4w9WgXcQ')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $videoId = $this->videoIdFromLink((string) $config['video_id']);

        $this->youTubeClient($run, $config)->delete('/videos?'.http_build_query(['id' => $videoId]));

        return ['deleted' => true, 'video_id' => $videoId];
    }
}
