<?php

use App\Http\Controllers\Runs\PublicRunShareController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Shared runs at their public link
|--------------------------------------------------------------------------
|
| Unauthenticated: the `{token}` is the link, and PublicRunShareController
| decides what it may answer. Kept out of routes/api/{internal,public}/ so
| none of their auth middleware applies.
|
*/

Route::prefix('v1/s/{token}')->name('run-shares.')->group(function (): void {
    Route::get('/', [PublicRunShareController::class, 'show'])->middleware('throttle:page-reads')->name('show');
    Route::get('meta', [PublicRunShareController::class, 'meta'])->middleware('throttle:page-reads')->name('meta');
});
