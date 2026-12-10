<?php

use Agent1o1\Agents\Enums\Channel;
use App\Http\Controllers\Api\Internal\V1\Channels\AgentChannelController;
use App\Http\Controllers\Api\Internal\V1\Channels\AgentChannelLimitController;
use App\Http\Controllers\Api\Internal\V1\Channels\AgentChannelPlacesController;
use App\Http\Controllers\Api\Internal\V1\Channels\AgentSlackAppController;
use App\Http\Controllers\Api\Internal\V1\Channels\AgentTelegramController;
use App\Http\Controllers\Api\Internal\V1\Channels\AgentWhatsAppController;
use App\Http\Controllers\Api\Internal\V1\Channels\ChannelAccountLinkController;
use App\Http\Controllers\Api\Internal\V1\Channels\ChannelInterestController;
use App\Http\Controllers\Api\Internal\V1\Channels\ChannelOptionsController;
use App\Http\Controllers\Api\Internal\V1\Channels\DiscordConnectionController;
use App\Http\Controllers\Api\Internal\V1\Channels\SlackConnectionController;
use App\Http\Controllers\Api\Internal\V1\Channels\TeamsConnectionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Agent channels
|--------------------------------------------------------------------------
|
| Where agents answer outside the app. The workspace's Slack connection
| (the platform's Slack app, shared with the assistant) and each agent's
| deployments on it.
|
*/

Route::middleware(['auth:api', 'workspace.context'])
    ->prefix('workspaces/{workspace}')
    ->scopeBindings()
    ->group(function () {
        Route::get('channels/options', ChannelOptionsController::class)->name('channels.options');
        Route::post('channels/{channel}/interest', ChannelInterestController::class)->whereIn('channel', array_map(fn (Channel $channel): string => $channel->value, Channel::external()))->middleware('throttle:20,1')->name('channels.interest');

        Route::prefix('channels/slack')->as('channels.slack.')->group(function () {
            Route::get('/', [SlackConnectionController::class, 'show'])->name('show');
            Route::post('install', [SlackConnectionController::class, 'install'])->name('install');
            Route::get('channels', [SlackConnectionController::class, 'channels'])->middleware('throttle:30,1')->name('channels');
        });

        Route::prefix('channels/discord')->as('channels.discord.')->group(function () {
            Route::get('/', [DiscordConnectionController::class, 'show'])->name('show');
            Route::post('install', [DiscordConnectionController::class, 'install'])->name('install');
            Route::get('guilds/{guild}/channels', [DiscordConnectionController::class, 'channels'])->middleware('throttle:30,1')->name('guilds.channels');
            Route::delete('guilds/{guild}', [DiscordConnectionController::class, 'destroy'])->name('guilds.destroy');
        });

        Route::prefix('channels/teams')->as('channels.teams.')->group(function () {
            Route::get('/', [TeamsConnectionController::class, 'show'])->name('show');
            Route::post('code', [TeamsConnectionController::class, 'code'])->middleware('throttle:10,1')->name('code');
            Route::get('package', [TeamsConnectionController::class, 'package'])->name('package');
            Route::delete('tenants/{tenant}', [TeamsConnectionController::class, 'destroy'])->name('tenants.destroy');
        });

        Route::prefix('agents/{agent}/channels')->as('agents.channels.')->group(function () {
            // The agent's own Slack app; before `{deployment}` so `slack-app` isn't read as one.
            Route::get('limits', [AgentChannelLimitController::class, 'index'])->name('limits.index');
            Route::put('limits', [AgentChannelLimitController::class, 'update'])->name('limits.update');

            Route::get('telegram', [AgentTelegramController::class, 'show'])->name('telegram.show');
            Route::put('telegram', [AgentTelegramController::class, 'update'])->middleware('throttle:10,1')->name('telegram.update');
            Route::patch('telegram', [AgentTelegramController::class, 'settings'])->name('telegram.settings');
            Route::delete('telegram', [AgentTelegramController::class, 'destroy'])->name('telegram.destroy');

            Route::get('whatsapp', [AgentWhatsAppController::class, 'show'])->name('whatsapp.show');
            Route::post('whatsapp', [AgentWhatsAppController::class, 'store'])->name('whatsapp.store');
            Route::put('whatsapp', [AgentWhatsAppController::class, 'update'])->middleware('throttle:10,1')->name('whatsapp.update');
            Route::put('whatsapp/template', [AgentWhatsAppController::class, 'template'])->name('whatsapp.template');
            Route::delete('whatsapp', [AgentWhatsAppController::class, 'destroy'])->name('whatsapp.destroy');

            Route::get('slack-app', [AgentSlackAppController::class, 'show'])->name('slack-app.show');
            Route::post('slack-app', [AgentSlackAppController::class, 'store'])->name('slack-app.store');
            Route::put('slack-app', [AgentSlackAppController::class, 'update'])->middleware('throttle:10,1')->name('slack-app.update');
            Route::delete('slack-app', [AgentSlackAppController::class, 'destroy'])->name('slack-app.destroy');

            Route::get('/', [AgentChannelController::class, 'index'])->name('index');
            Route::post('/', [AgentChannelController::class, 'store'])->name('store');
            Route::patch('{deployment}', [AgentChannelController::class, 'update'])->name('update');
            // The Slack channels a scheduled agent can post its reply in, through this deployment.
            Route::get('{deployment}/slack-channels', AgentChannelPlacesController::class)->middleware('throttle:30,1')->name('slack-channels');
            // The same for any channel that can be posted in (Slack channels, a Telegram bot's groups and channels).
            Route::get('{deployment}/places', AgentChannelPlacesController::class)->middleware('throttle:30,1')->name('places');
            Route::delete('{deployment}', [AgentChannelController::class, 'destroy'])->name('destroy');
        });
    });

// Linking a channel account (Discord, Teams) to the signed-in person, from
// a link the channel handed them. Not workspace-scoped: the link says which.
Route::middleware('auth:api')->prefix('channels/account-links')->as('channels.account-links.')->group(function () {
    Route::get('/', [ChannelAccountLinkController::class, 'show'])->name('show');
    Route::post('/', [ChannelAccountLinkController::class, 'store'])->middleware('throttle:20,1')->name('store');
});
