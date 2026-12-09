<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Archive or Lock Thread', 'Archives or reopens a thread, and locks or unlocks it so only moderators can write.', ActionEffect::Write)]
class DiscordArchiveThreadNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField('Thread', 'The thread\'s id, or pick it.')),
            'archive' => Field::select('Archive', ['unchanged' => 'Leave as it is', 'archive' => 'Archive', 'reopen' => 'Reopen'], null, 'archive'),
            'lock' => Field::select('Lock', ['unchanged' => 'Leave as it is', 'lock' => 'Lock', 'unlock' => 'Unlock'], null, 'unchanged'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $thread = $this->id($config, 'channel_id', 'The thread');
        $archive = (string) ($config['archive'] ?? 'archive');
        $lock = (string) ($config['lock'] ?? 'unchanged');

        $updated = (array) $this->discord($run, $config, 'PATCH', "/channels/{$thread}", [
            'archived' => $archive === 'archive' ? true : ($archive === 'reopen' ? false : null),
            'locked' => $lock === 'lock' ? true : ($lock === 'unlock' ? false : null),
        ]);

        return $this->shapeChannel($updated);
    }
}
