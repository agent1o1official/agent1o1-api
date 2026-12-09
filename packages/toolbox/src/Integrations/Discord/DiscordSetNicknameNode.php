<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Set Nickname', 'Changes a person\'s nickname in a server, or resets it.', ActionEffect::Write)]
class DiscordSetNicknameNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'user_id' => Field::required(Field::text('Person', 'Their id. Use the bot\'s own id to rename the bot.', '123456789012345678')),
            'nickname' => Field::text('Nickname', 'Up to 32 characters. Leave empty to reset it.'),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $user = $this->id($config, 'user_id', 'The person');
        $nickname = trim((string) ($config['nickname'] ?? ''));

        if (mb_strlen($nickname) > 32) {
            throw new InvalidArgumentException('A nickname is at most 32 characters.');
        }

        $member = (array) $this->discord($run, $config, 'PATCH', "/guilds/{$guild}/members/{$user}", ['nick' => $nickname !== '' ? $nickname : null], reason: $config['reason'] ?? null, keepNulls: true);

        return $this->shapeMember($member);
    }
}
