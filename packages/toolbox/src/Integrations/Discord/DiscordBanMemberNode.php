<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Ban Member', 'Bans a person from a server, optionally deleting what they posted in the last days.', ActionEffect::Destructive)]
class DiscordBanMemberNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'user_id' => Field::required(Field::text('Person', 'Their id. They don\'t have to be in the server.', '123456789012345678')),
            'delete_days' => Field::integer('Delete their messages of the last (days)', '0 to 7.', 0, 0, 7),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $user = $this->id($config, 'user_id', 'The person');
        $days = (int) ($config['delete_days'] ?? 0);

        if ($days < 0 || $days > 7) {
            throw new InvalidArgumentException('Messages can be deleted for the last 0 to 7 days.');
        }

        $this->discord($run, $config, 'PUT', "/guilds/{$guild}/bans/{$user}", ['delete_message_seconds' => $days * 86400], reason: $config['reason'] ?? null);

        return ['banned' => true, 'guild' => $guild, 'user_id' => $user];
    }
}
