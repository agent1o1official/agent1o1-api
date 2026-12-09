<?php

namespace App\Nodes\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Send Direct Message', 'Sends a private message to a person. They must share a server with the bot and allow messages from server members.', ActionEffect::External)]
class DiscordSendDirectMessageNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'user_id' => Field::required(Field::text('Person', 'The person\'s id (a number), or map it from an earlier step.', '123456789012345678')),
            ...$this->messageFields(reply: false),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $user = $this->id($config, 'user_id', 'The person');
        $body = $this->messageBody($config);
        $dm = (array) $this->discord($run, $config, 'POST', '/users/@me/channels', ['recipient_id' => $user]);
        $message = (array) $this->discord($run, $config, 'POST', "/channels/{$dm['id']}/messages", $body);

        return [...$this->shapeMessage($message), 'user_id' => $user, 'dm_channel_id' => $dm['id']];
    }
}
