<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Send Sticker', 'Sends a sticker from a link to a WEBP file or a Telegram file id.', ActionEffect::External)]
class TelegramSendStickerNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'sticker'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'sticker' => Field::text('Sticker', 'A link to a WEBP, TGS or WEBM sticker or the file id of one Telegram already has.', 'https://example.com/file'),
                ...$this->sendFields(buttons: true),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $message = $this->call($run, $config, 'sendSticker', [
            'chat_id' => $chat,
            'sticker' => $this->requiredString($config, 'sticker', 'The sticker'),
            ...$this->sendOptions($config),
        ]);

        return $this->shapeMessage((array) $message);
    }
}
