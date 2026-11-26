<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Channels\HandleTeamsActivityJob;
use App\Services\Channels\Teams\BotFrameworkAuth;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The platform Teams bot's messaging endpoint. Bot Framework signs every
 * request (`BotFrameworkAuth`); the activity is queued and answered at
 * once, since replies are posted back through the Connector API.
 */
class TeamsMessagesController extends Controller
{
    public function __invoke(Request $request, BotFrameworkAuth $auth): Response
    {
        $activity = $request->json()->all();

        $serviceUrl = $activity['serviceUrl'] ?? null;

        abort_unless($auth->verify($request->header('Authorization'), is_string($serviceUrl) ? $serviceUrl : null), 401, 'Invalid Bot Framework token.');

        HandleTeamsActivityJob::dispatch($activity);

        return response()->noContent(202);
    }
}
