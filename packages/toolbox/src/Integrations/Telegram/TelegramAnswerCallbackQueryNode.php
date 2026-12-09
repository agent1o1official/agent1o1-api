<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Answer Button Press', 'Answers a button press so the button stops showing a spinner, optionally with a short notice or an alert.', ActionEffect::External)]
class TelegramAnswerCallbackQueryNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [
            'callback_query_id' => Field::required(Field::text('Button press id', 'The callback_query_id from the "Button pressed" trigger.')),
            'text' => Field::text('Notice', 'A short text shown to the person. Up to 200 characters.'),
            'show_alert' => Field::boolean('Show as an alert', 'A pop-up they must dismiss, instead of a brief toast.'),
            'url' => Field::advanced(Field::text('Open a link', 'A link to open, for a game or a t.me link to the bot.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $text = (string) ($config['text'] ?? '');

        if (mb_strlen($text) > 200) {
            throw new InvalidArgumentException('The notice is over Telegram\'s limit of 200 characters.');
        }

        $this->call($run, $config, 'answerCallbackQuery', [
            'callback_query_id' => $this->requiredString($config, 'callback_query_id', 'The button press id'),
            'text' => $text !== '' ? $text : null,
            'show_alert' => filter_var($config['show_alert'] ?? false, FILTER_VALIDATE_BOOLEAN) ?: null,
            'url' => filled($config['url'] ?? null) ? (string) $config['url'] : null,
        ]);

        return ['answered' => true, 'callback_query_id' => (string) $config['callback_query_id']];
    }
}
