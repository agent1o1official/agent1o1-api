<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Unsubscribe from Channel', 'Unsubscribes the connected account from a channel.', ActionEffect::Destructive)]
class YouTubeUnsubscribeFromChannelNode extends AbstractYouTubeNode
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

        $subscription = $this->youTubeClient($run, $config)->get('/subscriptions', ['part' => 'id', 'mine' => 'true', 'forChannelId' => $channelId])['items'][0] ?? null;

        if (! is_array($subscription)) {
            throw new RuntimeException("YouTube: the connected account is not subscribed to the channel \"{$channelId}\".");
        }

        $this->youTubeClient($run, $config)->delete('/subscriptions?'.http_build_query(['id' => $subscription['id']]));

        return ['unsubscribed' => true, 'channel_id' => $channelId];
    }
}
