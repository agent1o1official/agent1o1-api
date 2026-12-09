<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Comment', 'Deletes a comment or reply written by the connected account, or a comment on one of its videos.', ActionEffect::Destructive)]
class YouTubeDeleteCommentNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'comment_id' => Field::required(Field::text('Comment ID', 'The comment_id from List Comments or the New comment trigger.', 'Ugxxxxxxxxxxxxxxxxxxxxxxxxxx')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->youTubeClient($run, $config)->delete('/comments?'.http_build_query(['id' => $config['comment_id']]));

        return ['deleted' => true, 'comment_id' => $config['comment_id']];
    }
}
