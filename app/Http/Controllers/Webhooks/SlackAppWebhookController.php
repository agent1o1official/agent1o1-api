<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Channels\HandleSlackAgentEventJob;
use App\Jobs\Channels\HandleSlackAssistantThreadJob;
use App\Models\Channels\SlackAppConnection;
use App\Services\Channels\Slack\SlackAssistantThreads;
use App\Services\Channels\Slack\SlackEvents;
use App\Services\Channels\Slack\SlackInteractions;
use App\Services\Channels\Slack\SlackSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * An agent's own Slack app (`SlackAppConnection`): its Events and
 * Interactivity URLs, addressed by the connection's id and verified with
 * its own signing secret. Everything that arrives is for its agent.
 *
 * Slack checks the Events URL (`url_verification`) as soon as the app is
 * created from its manifest, before the secret is pasted in here; that
 * check only echoes Slack's challenge back, so it is answered unsigned.
 */
class SlackAppWebhookController extends Controller
{
    public function events(Request $request, SlackAppConnection $connection, SlackSignature $signature, SlackEvents $events): JsonResponse
    {
        $payload = $request->json()->all();

        if (($payload['type'] ?? null) === 'url_verification') {
            return response()->json(['challenge' => (string) ($payload['challenge'] ?? '')]);
        }

        abort_unless($connection->isConnected() && $signature->verify($request, $connection->slackSigningSecret()), 401, 'Invalid Slack signature.');

        $event = $payload['event'] ?? [];

        if (! is_array($event) || ($payload['team_id'] ?? null) !== $connection->slack_team_id) {
            return response()->json(['ok' => true]);
        }

        if (SlackAssistantThreads::isThreadEvent($event)) {
            dispatch(HandleSlackAssistantThreadJob::for($connection, $event));
        } elseif ($events->isForAgents($connection, $event)) {
            dispatch(HandleSlackAgentEventJob::for($connection, (string) ($payload['event_id'] ?? ''), $event));
        }

        return response()->json(['ok' => true]);
    }

    public function interactions(Request $request, SlackAppConnection $connection, SlackSignature $signature, SlackInteractions $interactions): Response
    {
        abort_unless($connection->isConnected() && $signature->verify($request, $connection->slackSigningSecret()), 401, 'Invalid Slack signature.');

        $payload = json_decode((string) $request->input('payload'), true);

        if (is_array($payload) && ($payload['type'] ?? null) === 'block_actions') {
            $interactions->handle($connection, $payload);
        }

        return response()->noContent(200);
    }
}
