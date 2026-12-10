<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Api\Internal\V1\Channels\Concerns\ChecksChannelAvailability;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Channels\TelegramBot;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelDeployments;
use App\Services\Channels\Telegram\TelegramApi;
use App\Services\Channels\Telegram\TelegramBotProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An agent's own Telegram bot: make a bot with @BotFather, paste its token
 * here, and the agent answers it. Connecting points the bot's webhook here
 * (with a secret only Telegram and this app know) and sets up the bot's
 * command menu and description; disconnecting removes the webhook.
 */
class AgentTelegramController extends Controller
{
    use ChecksChannelAvailability;

    /**
     * The columns a failed reconnect puts back, so the bot keeps answering
     * with the token and secret Telegram still holds.
     *
     * @var list<string>
     */
    private const array RESTORABLE = ['workspace_id', 'bot_id', 'bot_username', 'bot_token', 'webhook_secret', 'created_by'];

    public function show(Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $bot = TelegramBot::query()->where('agent_id', $agent->id)->first();

        return ApiResponse::success(['telegram' => $bot === null ? null : $this->present($bot)]);
    }

    public function update(Request $request, Workspace $workspace, Agent $agent, TelegramApi $telegram, ChannelDeployments $deployments, TelegramBotProfile $profile): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureChannelAvailable($workspace, Channel::Telegram);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $token = (string) $request->validate([
            'bot_token' => ['required', 'string', 'max:100', 'regex:/^\d+:[A-Za-z0-9_-]{30,}$/'],
        ], ['bot_token.regex' => 'That isn\'t a bot token. Copy the one @BotFather gave you (123456:ABC…).'])['bot_token'];

        try {
            $me = $telegram->getMe($token);
        } catch (ChannelApiException) {
            throw ValidationException::withMessages(['bot_token' => 'Telegram didn\'t accept that token. Copy it again from @BotFather.']);
        }

        if (TelegramBot::query()->where('bot_id', $me['id'])->where('agent_id', '!=', $agent->id)->exists()) {
            throw ValidationException::withMessages(['bot_token' => 'That bot already answers for another agent.']);
        }

        $previous = TelegramBot::query()->where('agent_id', $agent->id)->first()?->only(self::RESTORABLE);

        try {
            $bot = TelegramBot::query()->updateOrCreate(['agent_id' => $agent->id], [
                'workspace_id' => $workspace->id,
                'bot_id' => $me['id'],
                'bot_username' => $me['username'],
                'bot_token' => $token,
                'webhook_secret' => Str::random(48),
                'created_by' => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['bot_token' => 'That bot already answers for another agent.']);
        }

        try {
            $telegram->setWebhook($token, route('hooks.channels.telegram', $bot), (string) $bot->webhook_secret);
        } catch (ChannelApiException) {
            $this->restore($bot, $previous);

            throw ValidationException::withMessages(['bot_token' => 'Telegram couldn\'t be pointed at this agent just now. Try again in a moment.']);
        }

        DB::transaction(function () use ($agent, $request, $bot, $deployments): void {
            $bot->forceFill(['connected_at' => now()])->save();
            $deployments->deploy($agent, Channel::Telegram, $bot, DeploymentScope::Default, null, null, $request->user());
        });

        $profile->apply($bot);

        return ApiResponse::success(['telegram' => $this->present($bot)], "The agent now answers as @{$bot->bot_username}.");
    }

    /**
     * The bot's settings: whether it answers in groups too, or only in
     * private chats.
     */
    public function settings(Request $request, Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $validated = $request->validate(['answers_groups' => ['required', 'boolean']]);

        $bot = TelegramBot::query()->where('agent_id', $agent->id)->firstOrFail();
        $bot->forceFill(['answers_groups' => $validated['answers_groups']])->save();

        return ApiResponse::success(['telegram' => $this->present($bot)]);
    }

    /**
     * Its conversations stay in the agent's history.
     */
    public function destroy(Workspace $workspace, Agent $agent, TelegramApi $telegram): Response
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $bot = TelegramBot::query()->where('agent_id', $agent->id)->firstOrFail();

        try {
            $telegram->deleteWebhook((string) $bot->bot_token);
        } catch (ChannelApiException $e) {
            report($e);
        }

        DB::transaction(function () use ($bot): void {
            $bot->deployments()->delete();
            $bot->delete();
        });

        return ApiResponse::noContent();
    }

    /**
     * The bot row is saved before Telegram is pointed here, so its updates
     * never arrive for a bot that isn't stored, and the unique bot id settles
     * two agents connecting the same bot at once. When Telegram then refuses
     * the webhook, it still sends updates signed with the old secret, so the
     * old values go back; a bot connected for the first time is removed.
     *
     * @param  array<string, mixed>|null  $previous
     */
    private function restore(TelegramBot $bot, ?array $previous): void
    {
        if ($previous === null) {
            $bot->delete();

            return;
        }

        $bot->forceFill($previous)->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(TelegramBot $bot): array
    {
        return [
            'id' => $bot->id,
            'connected' => $bot->isConnected(),
            'username' => $bot->bot_username,
            'url' => $bot->bot_username === null ? null : "https://t.me/{$bot->bot_username}",
            'answers_groups' => $bot->answers_groups ?? true,
            'chats' => array_values($bot->chats ?? []),
            'connected_at' => $bot->connected_at,
        ];
    }
}
