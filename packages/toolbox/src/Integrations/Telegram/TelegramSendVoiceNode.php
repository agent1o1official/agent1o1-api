<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Voice Message', 'Sends an OGG (Opus), MP3 or M4A file as a voice message.', ActionEffect::External)]
class TelegramSendVoiceNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'voice'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'voice' => Field::text('Voice message', 'A link to an OGG (Opus), MP3 or M4A file or the file id of one Telegram already has.', 'https://example.com/file'),
                'caption' => Field::textarea('Caption', 'Up to 1024 characters.'),
                ...$this->sendFields(buttons: true),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $message = $this->call($run, $config, 'sendVoice', [
            'chat_id' => $chat,
            'voice' => $this->requiredString($config, 'voice', 'The voice message'),
            'caption' => $this->caption($config),
            ...$this->sendOptions($config),
        ]);

        return $this->shapeMessage((array) $message);
    }
}
