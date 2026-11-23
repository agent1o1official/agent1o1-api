<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Holds back the public API (`/api/public/v1`) and the API keys that open it.
 * While `app.public_api_enabled` is off they answer 404, as if the routes did
 * not exist, so nothing about them is advertised. It is on by default. Checked per
 * request rather than when routes are registered, so flipping the flag needs
 * no route cache rebuild.
 */
class EnsurePublicApiEnabled
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.public_api_enabled')) {
            throw new NotFoundHttpException;
        }

        return $next($request);
    }
}
