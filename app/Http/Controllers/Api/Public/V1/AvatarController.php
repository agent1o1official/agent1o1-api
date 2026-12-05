<?php

namespace App\Http\Controllers\Api\Public\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves an uploaded profile picture from the default disk, so the bucket can
 * stay private and the link never expires. Anyone holding the link can open
 * it: the file name is random, and a new upload gets a new one, which is also
 * why the response may be cached for good.
 */
class AvatarController extends Controller
{
    public function __invoke(string $file): StreamedResponse
    {
        $path = User::AVATAR_DIRECTORY.'/'.$file;

        abort_unless(Storage::exists($path), 404);

        return Storage::response($path, headers: [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
