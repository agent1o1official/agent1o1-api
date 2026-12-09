<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Forward Message', 'Forwards a message from one chat to another, keeping the original sender\'s name.', ActionEffect::External)]
class TelegramForwardMessageNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [
            'chat_id' => Field::required(Field::text('Forward to', 'The chat to send it to: its numeric id or @username.', '-1001234567890')),
            'from_chat_id' => Field::required(Field::text('From chat', 'The chat the message is in.', '-1009876543210')),
            'message_id' => Field::required(Field::integer('Message id')),
            'silent' => Field::advanced(Field::boolean('Send silently')),
            'protect_content' => Field::advanced(Field::boolean('Protect content')),
            'thread_id' => Field::advanced(Field::integer('Topic (thread) id')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $options = $this->sendOptions($config, formatting: false);
        $message = (array) $this->call($run, $config, 'forwardMessage', [
            'chat_id' => $chat,
            'from_chat_id' => $this->chat($config, 'from_chat_id'),
            'message_id' => $this->requiredInt($config, 'message_id', 'The message id'),
            'disable_notification' => $options['disable_notification'],
            'protect_content' => $options['protect_content'],
            'message_thread_id' => $options['message_thread_id'],
        ]);

        return $this->shapeMessage($message);
    }
}
