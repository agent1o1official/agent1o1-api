<?php

namespace App\Nodes\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Video', 'Permanently deletes a video from the connected account\'s channel.', ActionEffect::Destructive)]
class YouTubeDeleteVideoNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID or link', 'A video on the connected account\'s channel.', 'dQw4w9WgXcQ')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $videoId = $this->videoIdFromLink((string) $config['video_id']);

        $this->youTubeClient($run, $config)->delete('/videos?'.http_build_query(['id' => $videoId]));

        return ['deleted' => true, 'video_id' => $videoId];
    }
}
