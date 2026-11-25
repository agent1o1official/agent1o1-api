<?php

namespace App\Http\Controllers\Webhooks;

use App\Authorization\WorkspaceContext;
use App\Enums\Channels\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Models\Agents\Agent;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelDeployment;
use App\Models\User;
use App\Services\Channels\ChannelDeployments;
use App\Services\Channels\ChannelIdentities;
use App\Services\Channels\ChannelLinks;
use App\Services\Channels\Slack\SlackAdapter;
use App\Services\Channels\Slack\SlackMarkdown;
use App\Services\Channels\Slack\SlackSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The `/agent1o1` slash command, run in a Slack channel:
 *
 * - `use <agent>`: that agent answers mentions in this channel.
 * - `clear`: this channel goes back to the default agent.
 * - `agents`: which agents can be asked here, and who answers by default.
 * - `help` (or nothing): the above.
 *
 * Changing who answers needs a member who may manage agents. Replies are
 * only shown to whoever ran the command.
 */
class SlackCommandController extends Controller
{
    public function __invoke(Request $request, SlackSignature $signature, ChannelIdentities $identities, SlackAdapter $slack, ChannelDeployments $deployments): JsonResponse
    {
        abort_unless($signature->verify($request), 401, 'Invalid Slack signature.');

        $install = AssistantSlackInstall::query()->where('slack_team_id', (string) $request->input('team_id'))->with('workspace')->first();

        if ($install === null) {
            return $this->say('This Slack workspace isn\'t connected to agent1o1. An admin can connect it from the app.');
        }

        $text = trim((string) $request->input('text'));
        $verb = Str::lower(Str::before($text.' ', ' '));
        $argument = trim(Str::after($text, ' '));
        $channelId = (string) $request->input('channel_id');

        return match ($verb) {
            'use' => $this->use($install, $request, $argument, $identities, $slack, $deployments),
            'clear' => $this->clear($install, $request, $identities, $slack),
            'agents', 'list' => $this->agents($install, $channelId),
            default => $this->help(),
        };
    }

    private function use(AssistantSlackInstall $install, Request $request, string $name, ChannelIdentities $identities, SlackAdapter $slack, ChannelDeployments $deployments): JsonResponse
    {
        $user = $this->manager($install, (string) $request->input('user_id'), $identities, $slack);

        if (! $user instanceof User) {
            return $user;
        }

        $channelId = (string) $request->input('channel_id');

        if (str_starts_with($channelId, 'D')) {
            return $this->say('Run this in a channel: DMs always reach the agent you name.');
        }

        $agent = $name === '' ? null : Agent::query()
            ->where('workspace_id', $install->workspace_id)
            ->where(fn ($query) => $query->whereRaw('lower(name) = ?', [Str::lower($name)])->orWhere('slug', Str::lower($name)))
            ->first();

        if ($agent === null) {
            return $this->say($name === '' ? 'Name the agent: `use <agent>`.' : "There's no agent called *".SlackMarkdown::escape($name).'* in this workspace.');
        }

        try {
            $deployments->deploy($agent, Channel::Slack, $install, DeploymentScope::Channel, $channelId, (string) $request->input('channel_name'), $user, replace: true);
        } catch (ValidationException $e) {
            return $this->say((string) collect($e->errors())->flatten()->first());
        }

        return $this->say('*'.SlackMarkdown::escape($agent->name).'* now answers mentions in this channel. Invite the app here if you haven\'t: `/invite @'.$this->appName().'`.');
    }

    private function clear(AssistantSlackInstall $install, Request $request, ChannelIdentities $identities, SlackAdapter $slack): JsonResponse
    {
        $user = $this->manager($install, (string) $request->input('user_id'), $identities, $slack);

        if (! $user instanceof User) {
            return $user;
        }

        $deleted = ChannelDeployment::query()
            ->onConnection($install)
            ->where('scope', DeploymentScope::Channel)
            ->where('external_ref', (string) $request->input('channel_id'))
            ->delete();

        return $this->say($deleted > 0 ? 'This channel now uses the default agent.' : 'No agent was set for this channel.');
    }

    private function agents(AssistantSlackInstall $install, string $channelId): JsonResponse
    {
        $live = ChannelDeployment::query()->onConnection($install)->live()->with('agent')->get();

        if ($live->isEmpty()) {
            return $this->say('No agents are set up for Slack yet. Deploy one from the agent\'s Channels panel: '.ChannelLinks::agents($install->workspace_id));
        }

        $here = $live->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Channel && $d->external_ref === $channelId)
            ?? $live->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Default);

        $names = $live->unique('agent_id')->map(fn (ChannelDeployment $d): string => '• '.SlackMarkdown::escape($d->agent->name))->sort()->implode("\n");

        return $this->say(implode("\n", array_filter([
            $here !== null ? '*'.SlackMarkdown::escape($here->agent->name).'* answers mentions here.' : 'No agent answers mentions here by default: you\'ll be asked which one.',
            "Agents you can ask with `ask <agent> …`:\n{$names}",
        ])));
    }

    private function help(): JsonResponse
    {
        $command = config('assistant.channels.slack.command');

        return $this->say(implode("\n", [
            "*{$command} use <agent>*: that agent answers mentions in this channel.",
            "*{$command} clear*: this channel goes back to the default agent.",
            "*{$command} agents*: which agents you can ask here.",
            'Mention the app with a question to ask the channel\'s agent, or start with `ask <agent>` to ask another. Reply in the thread to carry on.',
        ]));
    }

    /**
     * The member running the command, when they may manage agents; else the
     * reply saying why not.
     */
    private function manager(AssistantSlackInstall $install, string $slackUserId, ChannelIdentities $identities, SlackAdapter $slack): User|JsonResponse
    {
        $user = $identities->forSender($install, $slackUserId, $slack)->user;

        if ($user === null) {
            return $this->say("I couldn't match your Slack account to a member of this workspace.");
        }

        if (! (WorkspaceContext::resolveRole($install->workspace, $user)?->has(Permission::AgentManage) ?? false)) {
            return $this->say('Only members who may manage agents can change who answers here.');
        }

        return $user;
    }

    private function appName(): string
    {
        return Str::slug((string) config('app.name')) ?: 'agent1o1';
    }

    private function say(string $text): JsonResponse
    {
        return response()->json(['response_type' => 'ephemeral', 'text' => $text]);
    }
}
