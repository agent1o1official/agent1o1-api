<?php

use App\Http\Controllers\Api\Internal\V1\Channels\AgentChannelController;
use App\Http\Controllers\Api\Internal\V1\Channels\ChannelOptionsController;
use App\Http\Controllers\Api\Internal\V1\Channels\SlackConnectionController;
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

        Route::prefix('agents/{agent}/channels')->as('agents.channels.')->group(function () {
            Route::get('/', [AgentChannelController::class, 'index'])->name('index');
            Route::post('/', [AgentChannelController::class, 'store'])->name('store');
            Route::patch('{deployment}', [AgentChannelController::class, 'update'])->name('update');
            Route::delete('{deployment}', [AgentChannelController::class, 'destroy'])->name('destroy');
        });
    });
