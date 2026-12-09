<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Channel', 'Deletes a channel, category or thread, with everything in it. This can\'t be undone.', ActionEffect::Destructive)]
class DiscordDeleteChannelNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField()),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');

        $this->discord($run, $config, 'DELETE', "/channels/{$channel}", reason: $config['reason'] ?? null);

        return ['deleted' => true, 'channel_id' => $channel];
    }
}
