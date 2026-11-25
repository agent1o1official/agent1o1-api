<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Assistant\AssistantSlackInstall;
use App\Services\Channels\ChannelCommands;
use App\Services\Channels\Slack\SlackAdapter;
use App\Services\Channels\Slack\SlackMarkdown;
use App\Services\Channels\Slack\SlackSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The platform Slack app's `/agent1o1` command, run in a Slack channel:
 * `use <agent>`, `clear`, `agents` and `help` (see `ChannelCommands`).
 * Replies are only shown to whoever ran it.
 */
class SlackCommandController extends Controller
{
    public function __invoke(Request $request, SlackSignature $signature, ChannelCommands $commands, SlackAdapter $slack): JsonResponse
    {
        abort_unless($signature->verify($request), 401, 'Invalid Slack signature.');

        $install = AssistantSlackInstall::query()->where('slack_team_id', (string) $request->input('team_id'))->first();

        if ($install === null) {
            return $this->say('This Slack workspace isn\'t connected to agent1o1. An admin can connect it from the app.');
        }

        $text = trim((string) $request->input('text'));
        $channelId = (string) $request->input('channel_id');

        if (in_array(Str::lower(Str::before($text.' ', ' ')), ['use', 'clear'], true) && str_starts_with($channelId, 'D')) {
            return $this->say('Run this in a channel: DMs always reach the agent you name.');
        }

        $reply = $commands->run($install, $slack, (string) $request->input('user_id'), $text, $channelId, $request->input('channel_name'), (string) config('assistant.channels.slack.command'));

        return $this->say(SlackMarkdown::convert($reply));
    }

    private function say(string $text): JsonResponse
    {
        return response()->json(['response_type' => 'ephemeral', 'text' => $text]);
    }
}
