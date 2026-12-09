<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the newest top-level comments on a video.', ActionEffect::Read)]
#[Trigger('YouTube: New comment', 'Starts the flow when someone comments on a video.', itemsPath: 'comments', pollMinutes: 10, newestFirst: true)]
class YouTubeListCommentsNode extends AbstractYouTubeNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID', 'The ID from the video\'s link (watch?v=...).', 'dQw4w9WgXcQ')),
            'max_results' => Field::integer('Max results', null, 20, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->youTubeClient($run, $config)->get('/commentThreads', [
            'part' => 'snippet',
            'videoId' => $config['video_id'],
            'order' => 'time',
            'textFormat' => 'plainText',
            'maxResults' => $config['max_results'] ?? 20,
        ]);

        return ['comments' => array_map(function (array $thread): array {
            $comment = (array) ($thread['snippet']['topLevelComment']['snippet'] ?? []);

            return [
                'comment_id' => $thread['id'] ?? null,
                'author' => $comment['authorDisplayName'] ?? null,
                'author_channel_id' => $comment['authorChannelId']['value'] ?? null,
                'text' => $comment['textDisplay'] ?? null,
                'likes' => (int) ($comment['likeCount'] ?? 0),
                'reply_count' => (int) ($thread['snippet']['totalReplyCount'] ?? 0),
                'published_at' => $comment['publishedAt'] ?? null,
                'video_id' => $comment['videoId'] ?? null,
            ];
        }, (array) ($response['items'] ?? []))];
    }

    /**
     * A comment's id is its stable id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['comment_id'] ?? '');
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 100];
    }
}
