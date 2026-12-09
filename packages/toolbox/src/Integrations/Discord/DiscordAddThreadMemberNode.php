<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Person to Thread', 'Adds a person to a thread.', ActionEffect::Write)]
class DiscordAddThreadMemberNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField('Thread', 'The thread\'s id.')),
            'user_id' => Field::required(Field::text('Person', 'Their id.', '123456789012345678')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $thread = $this->id($config, 'channel_id', 'The thread');
        $user = $this->id($config, 'user_id', 'The person');

        $this->discord($run, $config, 'PUT', "/channels/{$thread}/thread-members/{$user}");

        return ['added' => true, 'thread_id' => $thread, 'user_id' => $user];
    }
}
