<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Subscribe to Channel', 'Subscribes the connected account to a channel.', ActionEffect::Write)]
class YouTubeSubscribeToChannelNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::text('Channel ID or @handle', null, '@YouTubeCreators')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channelId = $this->resolveChannelId($run, $config, (string) $config['channel']);

        $response = $this->youTubeClient($run, $config)->post('/subscriptions?part=snippet', [
            'snippet' => ['resourceId' => ['kind' => 'youtube#channel', 'channelId' => $channelId]],
        ]);

        return $this->subscription($response) + ['channel_id' => $channelId];
    }
}
