<?php

namespace App\Services\Channels\Telegram;

use App\Models\Channels\TelegramBot;
use App\Services\Channels\ChannelApiException;

/**
 * How an agent's bot presents itself in Telegram: its command menu (`/`)
 * and the text a new chat shows, from the agent's name and description.
 */
class TelegramBotProfile
{
    /**
     * @var list<array{command: string, description: string}>
     */
    public const array COMMANDS = [
        ['command' => 'new', 'description' => 'Start a fresh conversation'],
        ['command' => 'stop', 'description' => 'Stop the answer being written'],
        ['command' => 'ask', 'description' => 'Ask a question in a group'],
        ['command' => 'help', 'description' => 'How to use this bot'],
    ];

    public function __construct(private readonly TelegramApi $telegram) {}

    /**
     * Best effort: the bot answers without them.
     */
    public function apply(TelegramBot $bot): bool
    {
        $agent = $bot->agent;
        $token = (string) $bot->bot_token;
        $about = trim((string) $agent->description);

        try {
            $this->telegram->setMyCommands($token, self::COMMANDS);
            $this->telegram->setDescriptions(
                $token,
                ($about !== '' ? "{$agent->name}: {$about}" : "I'm {$agent->name}, an AI agent.")."\n\nAsk me anything: type, or send a voice message, a photo or a document.",
                $about !== '' ? $about : "{$agent->name}, an AI agent.",
            );
        } catch (ChannelApiException $e) {
            report($e);

            return false;
        }

        return true;
    }
}
