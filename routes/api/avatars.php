<?php

use App\Http\Controllers\Api\Public\V1\AvatarController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Profile pictures
|--------------------------------------------------------------------------
|
| Unauthenticated, because an <img> tag cannot send a bearer token.
|
*/

Route::get('v1/public/avatars/{file}', AvatarController::class)
    ->where('file', '[A-Za-z0-9_-]+\.(jpg|jpeg|png|gif|bmp|webp|avif)')
    ->middleware('throttle:600,1')
    ->name('avatars.show');
