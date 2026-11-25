<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Assistant\AssistantSlackInstall;
use App\Services\Channels\Slack\SlackInteractions;
use App\Services\Channels\Slack\SlackResponseUrl;
use App\Services\Channels\Slack\SlackSignature;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The platform Slack app's interactivity endpoint: buttons on messages
 * agents post (approve/reject, a question's answers, picking an agent).
 * See `ChannelButtons` for what each does and who may click it.
 *
 * Unlike the buttons on approval notifications (`SlackAgentActionController`),
 * the person clicking is known here: their Slack account is matched to a
 * member.
 */
class SlackInteractionsController extends Controller
{
    public function __invoke(Request $request, SlackSignature $signature, SlackInteractions $interactions, SlackResponseUrl $responses): Response
    {
        abort_unless($signature->verify($request), 401, 'Invalid Slack signature.');

        $payload = json_decode((string) $request->input('payload'), true);

        if (! is_array($payload) || ($payload['type'] ?? null) !== 'block_actions') {
            return response()->noContent(200);
        }

        $install = AssistantSlackInstall::query()->where('slack_team_id', (string) ($payload['team']['id'] ?? ''))->first();

        if ($install === null) {
            $responses->tell((string) ($payload['response_url'] ?? ''), 'This app is no longer connected to this workspace.');

            return response()->noContent(200);
        }

        $interactions->handle($install, $payload);

        return response()->noContent(200);
    }
}
