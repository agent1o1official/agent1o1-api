<?php

namespace App\Console\Commands\Channels;

use App\Models\Channels\TelegramBot;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\Telegram\TelegramApi;
use App\Services\Channels\Telegram\TelegramBotProfile;
use Illuminate\Console\Command;

/**
 * Brings agents' connected Telegram bots up to date: the updates their
 * webhook is sent (`TelegramApi::AGENT_UPDATES`), their command menu and
 * description. Run once after a release that changes them; bots connected
 * since are already current. Nothing waiting for a bot is dropped.
 */
class RefreshTelegramBotsCommand extends Command
{
    protected $signature = 'channels:telegram-refresh';

    protected $description = 'Refresh the webhook, command menu and description of agents\' Telegram bots.';

    public function handle(TelegramApi $telegram, TelegramBotProfile $profile): int
    {
        $refreshed = 0;
        $failed = 0;

        TelegramBot::query()->whereNotNull('connected_at')->with('agent')->eachById(function (TelegramBot $bot) use ($telegram, $profile, &$refreshed, &$failed): void {
            try {
                $telegram->setWebhook((string) $bot->bot_token, route('hooks.channels.telegram', $bot), (string) $bot->webhook_secret, dropPending: false);
            } catch (ChannelApiException $e) {
                $this->warn("@{$bot->bot_username}: {$e->error}");
                $failed++;

                return;
            }

            $profile->apply($bot);
            $refreshed++;
        });

        $this->info("Refreshed {$refreshed} bot(s)".($failed > 0 ? ", {$failed} failed." : '.'));

        return self::SUCCESS;
    }
}
