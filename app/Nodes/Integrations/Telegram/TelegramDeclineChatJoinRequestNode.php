<?php

namespace App\Nodes\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Decline Join Request', 'Turns down someone who asked to join a group or channel.', ActionEffect::Write)]
class TelegramDeclineChatJoinRequestNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'user_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'user_id' => Field::integer('Person id', 'From the "Join request" trigger.'),
            ],
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $user = $this->requiredInt($config, 'user_id', 'The person id');

        $this->call($run, $config, 'declineChatJoinRequest', ['chat_id' => $chat, 'user_id' => $user]);

        return ['declined' => true, 'chat_id' => $chat, 'user_id' => $user];
    }
}
