<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Invite', 'Creates an invite link to a channel, with an optional expiry and use limit.', ActionEffect::Write)]
class DiscordCreateInviteNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'channel_id' => Field::required($this->channelField('Channel', 'The channel people land in.')),
            'expires_in_hours' => Field::integer('Expires after (hours)', 'Up to 168 (7 days). 0 never expires.', 24, 0, 168),
            'max_uses' => Field::integer('Max uses', '0 for no limit.', 0, 0, 100),
            'temporary' => Field::advanced(Field::boolean('Temporary membership', 'People are removed when they go offline unless given a role.')),
            'unique' => Field::advanced(Field::boolean('Always a new link', 'Do not reuse a similar existing invite.', true)),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = $this->id($config, 'channel_id', 'The channel');

        $invite = (array) $this->discord($run, $config, 'POST', "/channels/{$channel}/invites", [
            'max_age' => (int) ($config['expires_in_hours'] ?? 24) * 3600,
            'max_uses' => (int) ($config['max_uses'] ?? 0),
            'temporary' => filter_var($config['temporary'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'unique' => filter_var($config['unique'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ], reason: $config['reason'] ?? null);

        return ['code' => $invite['code'] ?? null, 'url' => isset($invite['code']) ? 'https://discord.gg/'.$invite['code'] : null, 'channel_id' => $channel, 'max_uses' => $invite['max_uses'] ?? null, 'expires_at' => $invite['expires_at'] ?? null];
    }
}
