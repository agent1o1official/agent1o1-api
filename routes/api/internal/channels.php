<?php

use App\Http\Controllers\Api\Internal\V1\Channels\AgentChannelController;
use App\Http\Controllers\Api\Internal\V1\Channels\AgentSlackAppController;
use App\Http\Controllers\Api\Internal\V1\Channels\ChannelAccountLinkController;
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

        Route::prefix('channels/slack')->as('channels.slack.')->group(function () {
            Route::get('/', [SlackConnectionController::class, 'show'])->name('show');
            Route::post('install', [SlackConnectionController::class, 'install'])->name('install');
            Route::get('channels', [SlackConnectionController::class, 'channels'])->middleware('throttle:30,1')->name('channels');
        });

        Route::prefix('channels/discord')->as('channels.discord.')->group(function () {
            Route::get('/', [DiscordConnectionController::class, 'show'])->name('show');
            Route::post('install', [DiscordConnectionController::class, 'install'])->name('install');
            // The controller checks the server is this workspace's.
            Route::get('guilds/{guild}/channels', [DiscordConnectionController::class, 'channels'])->withoutScopedBindings()->middleware('throttle:30,1')->name('guilds.channels');
            Route::delete('guilds/{guild}', [DiscordConnectionController::class, 'destroy'])->withoutScopedBindings()->name('guilds.destroy');
        });

        Route::prefix('channels/teams')->as('channels.teams.')->group(function () {
            Route::get('/', [TeamsConnectionController::class, 'show'])->name('show');
            Route::post('code', [TeamsConnectionController::class, 'code'])->middleware('throttle:10,1')->name('code');
            Route::get('package', [TeamsConnectionController::class, 'package'])->name('package');
            // The controller checks the organisation is this workspace's.
            Route::delete('tenants/{tenant}', [TeamsConnectionController::class, 'destroy'])->withoutScopedBindings()->name('tenants.destroy');
        });

        Route::prefix('agents/{agent}/channels')->as('agents.channels.')->group(function () {
            // The agent's own Slack app; before `{deployment}` so `slack-app` isn't read as one.
            Route::get('slack-app', [AgentSlackAppController::class, 'show'])->name('slack-app.show');
            Route::post('slack-app', [AgentSlackAppController::class, 'store'])->name('slack-app.store');
            Route::put('slack-app', [AgentSlackAppController::class, 'update'])->middleware('throttle:10,1')->name('slack-app.update');
            Route::delete('slack-app', [AgentSlackAppController::class, 'destroy'])->name('slack-app.destroy');

            Route::get('/', [AgentChannelController::class, 'index'])->name('index');
            Route::post('/', [AgentChannelController::class, 'store'])->name('store');
            Route::patch('{deployment}', [AgentChannelController::class, 'update'])->name('update');
            Route::delete('{deployment}', [AgentChannelController::class, 'destroy'])->name('destroy');
        });
    });

// Linking a channel account (Discord, Teams) to the signed-in person, from
// a link the channel handed them. Not workspace-scoped: the link says which.
Route::middleware('auth:api')->prefix('channels/account-links')->as('channels.account-links.')->group(function () {
    Route::get('/', [ChannelAccountLinkController::class, 'show'])->name('show');
    Route::post('/', [ChannelAccountLinkController::class, 'store'])->middleware('throttle:20,1')->name('store');
});
