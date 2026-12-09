<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Rename Channel', 'Changes a channel\'s name.', ActionEffect::Write)]
class SlackRenameChannelNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'channel' => Field::required(Field::dynamic('Channel', 'slack.channels', 'Pick a channel, or enter a channel ID.', 'C0123456789')),
            'name' => Field::required(Field::text('New name', 'Lowercase letters, numbers, hyphens and underscores, up to 80 characters.', 'project-launch')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'conversations.rename', $config, ['channel' => $config['channel'], 'name' => $config['name']]);
    }
}
