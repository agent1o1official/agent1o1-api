<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Invite', 'Revokes an invite link.', ActionEffect::Destructive)]
class DiscordDeleteInviteNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'code' => Field::required(Field::text('Invite code', 'The part after discord.gg/.', 'abc123')),
            'reason' => Field::advanced(Field::text('Reason', 'Shown in the server\'s audit log.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $code = basename(trim($this->requiredString($config, 'code', 'The invite code')));

        $this->discord($run, $config, 'DELETE', '/invites/'.rawurlencode($code), reason: $config['reason'] ?? null);

        return ['deleted' => true, 'code' => $code];
    }
}
