<?php

namespace App\Console\Commands\Channels;

use App\Services\Channels\ChannelApiException;
use App\Services\Channels\Discord\DiscordApi;
use App\Services\Channels\Discord\DiscordCommands;
use Illuminate\Console\Command;

/**
 * Registers the Discord app's slash commands (`/ask`, `/agents`) with
 * Discord. Run once after setting up the app, and again when the commands
 * change; Discord takes up to an hour to show changes everywhere.
 */
class RegisterDiscordCommandsCommand extends Command
{
    protected $signature = 'channels:discord-commands';

    protected $description = 'Register the Discord app\'s slash commands with Discord.';

    public function handle(DiscordApi $discord): int
    {
        if (blank(config('channels.discord.application_id')) || blank(config('channels.discord.bot_token'))) {
            $this->error('Set DISCORD_APPLICATION_ID and DISCORD_BOT_TOKEN first.');

            return self::FAILURE;
        }

        try {
            $discord->registerCommands(DiscordCommands::definitions());
        } catch (ChannelApiException $e) {
            $this->error("Discord refused the commands: {$e->error}");

            return self::FAILURE;
        }

        $this->info('Registered /ask and /agents.');

        return self::SUCCESS;
    }
}
