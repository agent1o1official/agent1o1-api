<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Channel', 'Creates a new Slack channel, public or private.', ActionEffect::Write)]
class SlackCreateChannelNode extends AbstractSlackNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Channel name', 'Lowercase, no spaces, up to 80 characters.', 'project-updates')),
            'is_private' => Field::boolean('Private channel'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, 'conversations.create', $config, array_filter([
            'name' => $config['name'],
            'is_private' => $config['is_private'] ?? null,
        ], fn ($value) => $value !== null));
    }
}
