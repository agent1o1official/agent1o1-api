<?php

use App\Http\Controllers\Hosted\HostedAgentPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Agents' public chat pages
|--------------------------------------------------------------------------
|
| Unauthenticated: `{slug}` is the page's link, and HostedAgentPageController
| decides what a visitor may do. Kept out of routes/api/{internal,public}/
| so none of their auth middleware applies.
|
*/

Route::prefix('v1/a/{slug}')->name('hosted-agents.')->group(function (): void {
    Route::get('/', [HostedAgentPageController::class, 'show'])->middleware('throttle:hosted-reads')->name('show');
    Route::post('unlock', [HostedAgentPageController::class, 'unlock'])->middleware('throttle:hosted-unlock')->name('unlock');
    Route::post('conversations', [HostedAgentPageController::class, 'start'])->middleware('throttle:hosted-start')->name('conversations.store');
    Route::get('conversations/{conversation}', [HostedAgentPageController::class, 'transcript'])->middleware('throttle:hosted-reads')->name('conversations.show');
    Route::post('conversations/{conversation}/messages', [HostedAgentPageController::class, 'send'])->middleware('throttle:hosted-messages')->name('conversations.messages.store');
    Route::get('conversations/{conversation}/attachments/{attachment}', [HostedAgentPageController::class, 'attachment'])->middleware('throttle:hosted-reads')->name('conversations.attachments.show');
});
