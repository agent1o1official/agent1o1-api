<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Reply to Comment', 'Replies to a comment as the connected account.', ActionEffect::Write)]
class YouTubeReplyToCommentNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'comment_id' => Field::required(Field::text('Comment ID', 'The comment to reply to: the comment_id from List Comments or the New comment trigger.', 'Ugxxxxxxxxxxxxxxxxxxxxxxxxxx')),
            'text' => Field::required(Field::textarea('Reply')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->youTubeClient($run, $config)->post('/comments?part=snippet', [
            'snippet' => ['parentId' => $config['comment_id'], 'textOriginal' => $config['text']],
        ]);

        return [
            'reply_id' => $response['id'] ?? null,
            'comment_id' => $config['comment_id'],
            'text' => $response['snippet']['textDisplay'] ?? $config['text'],
            'published_at' => $response['snippet']['publishedAt'] ?? null,
        ];
    }
}
