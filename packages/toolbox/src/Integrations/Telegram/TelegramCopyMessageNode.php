<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Copy Message', 'Sends a copy of a message to another chat, without a "forwarded from" line.', ActionEffect::External)]
class TelegramCopyMessageNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [
            'chat_id' => Field::required(Field::text('Copy to', 'The chat to send it to: its numeric id or @username.', '-1001234567890')),
            'from_chat_id' => Field::required(Field::text('From chat', 'The chat the message is in.', '-1009876543210')),
            'message_id' => Field::required(Field::integer('Message id')),
            'caption' => Field::advanced(Field::textarea('New caption', 'Replaces the original caption. Leave empty to keep it.')),
            ...$this->sendFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $result = (array) $this->call($run, $config, 'copyMessage', [
            'chat_id' => $chat,
            'from_chat_id' => $this->chat($config, 'from_chat_id'),
            'message_id' => $this->requiredInt($config, 'message_id', 'The message id'),
            'caption' => $this->caption($config),
            ...$this->sendOptions($config),
        ]);

        return ['message_id' => $result['message_id'] ?? null, 'chat_id' => $chat];
    }
}
