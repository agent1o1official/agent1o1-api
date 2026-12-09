<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Chat Action', 'Shows "typing…" or "sending a photo…" in a chat for a few seconds, while a longer step runs.', ActionEffect::External)]
class TelegramSendChatActionNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'action' => Field::select('Action', ['typing' => 'Typing', 'upload_photo' => 'Sending a photo', 'record_video' => 'Recording a video', 'upload_video' => 'Sending a video', 'record_voice' => 'Recording a voice message', 'upload_voice' => 'Sending a voice message', 'upload_document' => 'Sending a file', 'find_location' => 'Choosing a location'], null, 'typing'),
                'thread_id' => Field::advanced(Field::integer('Topic (thread) id')),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $action = (string) ($config['action'] ?? 'typing');
        $thread = $config['thread_id'] ?? null;

        $this->call($run, $config, 'sendChatAction', ['chat_id' => $chat, 'action' => $action, 'message_thread_id' => is_numeric($thread) ? (int) $thread : null]);

        return ['sent' => true, 'chat_id' => $chat, 'action' => $action];
    }
}
