<?php

namespace Agent1o1\Toolbox\Integrations\ZohoCliq;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Chat Message', 'Posts a message to a chat (a group or direct chat) by its chat id.', ActionEffect::External)]
class ZohoCliqSendChatMessageNode extends AbstractZohoCliqNode
{
    protected function configFields(): array
    {
        return [
            'chat_id' => Field::required(Field::text('Chat id', 'From a previous step, e.g. CT_2230...')),
            'text' => Field::required(Field::textarea('Message')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chatId($config);

        $sent = $this->cliq($run, $config, 'POST', "/chats/{$chat}/message", [], ['text' => $this->requiredString($config, 'text', 'The message')]);

        return ['sent' => true, 'chat_id' => $chat, 'id' => isset($sent['message_id']) ? (string) $sent['message_id'] : (isset($sent['id']) ? (string) $sent['id'] : null)];
    }
}
