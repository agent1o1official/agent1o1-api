<?php

namespace App\Services\Channels;

use App\Authorization\WorkspaceContext;
use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\ChannelConnection;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Permission;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelDeployment;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Managing who answers from inside a channel, the same on Slack
 * (`/agent1o1 …`), Teams (`@bot use …`) and Discord (`/agents …`):
 *
 * - `use <agent>`: that agent answers mentions in this channel.
 * - `clear`: this channel goes back to the default agent.
 * - `agents`: which agents can be asked here, and who answers by default.
 * - `help` (or anything else): the above.
 *
 * Changing who answers needs a member who may manage agents.
 */
class ChannelCommands
{
    public const array VERBS = ['use', 'clear', 'agents', 'list', 'help'];

    public function __construct(
        private readonly ChannelIdentities $identities,
        private readonly ChannelDeployments $deployments,
    ) {}

    /**
     * @param  string  $place  the channel's id on the connection
     * @param  string  $how  how commands are written here, for the help text (`/agent1o1`, `@Bot`)
     * @return string the reply, in Markdown
     */
    public function run(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId, string $text, string $place, ?string $placeName, string $how): string
    {
        $text = trim($text);
        $verb = Str::lower(Str::before($text.' ', ' '));
        $argument = trim(Str::after($text, ' '));
        $argument = $verb === $text ? '' : $argument;

        return match ($verb) {
            'use' => $this->use($connection, $adapter, $externalUserId, $argument, $place, $placeName),
            'clear' => $this->clear($connection, $adapter, $externalUserId, $place),
            'agents', 'list' => $this->agents($connection, $adapter, $place),
            default => $this->help($how),
        };
    }

    private function use(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId, string $name, string $place, ?string $placeName): string
    {
        $user = $this->manager($connection, $adapter, $externalUserId);

        if (! $user instanceof User) {
            return $user;
        }

        $agent = $name === '' ? null : Agent::query()
            ->where('workspace_id', $connection->workspaceKey())
            ->where(fn ($query) => $query->whereRaw('lower(name) = ?', [Str::lower($name)])->orWhere('slug', Str::lower($name)))
            ->first();

        if ($agent === null) {
            return $name === '' ? 'Name the agent: `use <agent>`.' : "There's no agent called *{$name}* in this workspace.";
        }

        try {
            $this->deployments->deploy($agent, $adapter->channel(), $connection, DeploymentScope::Channel, $place, $placeName, $user, replace: true);
        } catch (ValidationException $e) {
            return (string) collect($e->errors())->flatten()->first();
        }

        return "*{$agent->name}* now answers mentions in this channel.";
    }

    private function clear(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId, string $place): string
    {
        $user = $this->manager($connection, $adapter, $externalUserId);

        if (! $user instanceof User) {
            return $user;
        }

        $deleted = ChannelDeployment::query()
            ->onConnection($connection)
            ->where('scope', DeploymentScope::Channel)
            ->where('external_ref', $place)
            ->delete();

        return $deleted > 0 ? 'This channel now uses the default agent.' : 'No agent was set for this channel.';
    }

    private function agents(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $place): string
    {
        $live = ChannelDeployment::query()->onConnection($connection)->where('channel', $adapter->channel())->live()->with('agent')->get();

        if ($live->isEmpty()) {
            return 'No agents are set up here yet. Deploy one from the agent\'s Channels panel: '.ChannelLinks::agents($connection->workspaceKey());
        }

        $here = $live->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Channel && $d->external_ref === $place)
            ?? $live->first(fn (ChannelDeployment $d): bool => $d->scope === DeploymentScope::Default);

        $names = $live->unique('agent_id')->map(fn (ChannelDeployment $d): string => "- {$d->agent->name}")->sort()->implode("\n");

        return implode("\n", [
            $here !== null ? "*{$here->agent->name}* answers mentions here." : 'No agent answers mentions here by default: you\'ll be asked which one.',
            "Agents you can ask with `ask <agent> …`:\n{$names}",
        ]);
    }

    private function help(string $how): string
    {
        return implode("\n", [
            "*{$how} use <agent>*: that agent answers mentions in this channel.",
            "*{$how} clear*: this channel goes back to the default agent.",
            "*{$how} agents*: which agents you can ask here.",
            'Mention the app with a question to ask the channel\'s agent, or start with `ask <agent>` to ask another. Reply in the thread to carry on.',
        ]);
    }

    /**
     * The member running the command, when they may manage agents; else why not.
     */
    private function manager(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId): User|string
    {
        $user = $this->identities->forSender($connection, $externalUserId, $adapter)->user;

        if ($user === null) {
            return "I couldn't match your account to a member of this workspace.";
        }

        $workspace = Workspace::query()->find($connection->workspaceKey());

        if ($workspace === null || ! (WorkspaceContext::resolveRole($workspace, $user)?->has(Permission::AgentManage) ?? false)) {
            return 'Only members who may manage agents can change who answers here.';
        }

        return $user;
    }
}
