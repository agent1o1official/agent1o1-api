<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\Assistant\HandleSlackMessageJob;
use App\Jobs\Channels\HandleSlackAgentEventJob;
use App\Jobs\Channels\HandleSlackAssistantThreadJob;
use App\Models\Assistant\AssistantSlackInstall;
use App\Services\Channels\Slack\SlackAssistantThreads;
use App\Services\Channels\Slack\SlackEvents;
use App\Services\Channels\Slack\SlackSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Slack Events API for the platform's Slack app: verifies Slack's
 * signature, answers the URL check, and queues each message for whoever
 * answers it: an agent (a mention in a channel, a reply in an agent's
 * thread, a DM naming an agent: see `SlackEvents`) or the assistant (every
 * other DM). Slack retries events it thinks were missed, so each is handled
 * once. Chats opened in Slack's Agents panel are DM threads like any other;
 * Slack's events about the panel itself go to `SlackAssistantThreads`.
 */
class AssistantSlackEventsController extends Controller
{
    public function __invoke(Request $request, SlackSignature $signature, SlackEvents $events): JsonResponse
    {
        abort_unless($signature->verify($request), 401, 'Invalid Slack signature.');

        $payload = $request->json()->all();

        if (($payload['type'] ?? null) === 'url_verification') {
            return response()->json(['challenge' => $payload['challenge'] ?? '']);
        }

        $event = $payload['event'] ?? [];
        $eventId = (string) ($payload['event_id'] ?? '');
        $teamId = (string) ($payload['team_id'] ?? '');

        if (! is_array($event)) {
            return response()->json(['ok' => true]);
        }

        $install = AssistantSlackInstall::query()->where('slack_team_id', $teamId)->first();

        if (SlackAssistantThreads::isThreadEvent($event)) {
            if ($install !== null) {
                dispatch(HandleSlackAssistantThreadJob::for($install, $event));
            }

            return response()->json(['ok' => true]);
        }

        // Agents dedupe on their own record of the event (`ChannelInbox`).
        if ($install !== null && $events->isForAgents($install, $event)) {
            dispatch(HandleSlackAgentEventJob::for($install, $eventId, $event));

            return response()->json(['ok' => true]);
        }

        if ($this->isDirectMessage($event) && ($eventId === '' || Cache::add("assistant-slack-event:{$eventId}", true, 3600))) {
            HandleSlackMessageJob::dispatch($teamId, $event);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * A person's own message in a DM, not the bot's replies, edits or joins.
     *
     * @param  array<string, mixed>  $event
     */
    private function isDirectMessage(array $event): bool
    {
        return ($event['type'] ?? null) === 'message'
            && ($event['channel_type'] ?? null) === 'im'
            && ! isset($event['bot_id'])
            && ! isset($event['subtype'])
            && isset($event['user'], $event['channel'], $event['ts']);
    }
}
