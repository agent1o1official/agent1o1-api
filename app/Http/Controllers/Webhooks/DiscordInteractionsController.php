<?php

namespace App\Http\Controllers\Webhooks;

use Agent1o1\Agents\Enums\Channel;
use App\Http\Controllers\Controller;
use App\Jobs\Channels\HandleDiscordAskJob;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelIdentity;
use App\Models\Channels\DiscordGuild;
use App\Services\Channels\ChannelAccountLinks;
use App\Services\Channels\ChannelButtons;
use App\Services\Channels\ChannelCommands;
use App\Services\Channels\Discord\DiscordAdapter;
use App\Services\Channels\Discord\DiscordInteraction;
use App\Services\Channels\Discord\DiscordSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The platform Discord app's interactions endpoint (Ed25519-signed):
 *
 * - `/ask message:… agent:…`: deferred at once, answered from the queue
 *   (`HandleDiscordAskJob`). Someone whose Discord account isn't linked yet
 *   is first given a link to link it, privately.
 * - `/agents list|use|clear`: who answers in this channel (`ChannelCommands`).
 * - Buttons on agents' messages: `ChannelButtons`.
 * - Autocomplete for the `agent` option: the agents deployed on this server.
 *
 * Everything private to the clicker is sent ephemeral (flag 64).
 */
class DiscordInteractionsController extends Controller
{
    private const int EPHEMERAL = 64;

    public function __construct(
        private readonly DiscordAdapter $discord,
        private readonly ChannelAccountLinks $links,
    ) {}

    public function __invoke(Request $request, DiscordSignature $signature, ChannelButtons $buttons, ChannelCommands $commands): JsonResponse
    {
        abort_unless($signature->verify($request), 401, 'Invalid request signature.');

        $interaction = new DiscordInteraction($request->json()->all());

        if ($interaction->type() === DiscordInteraction::PING) {
            return response()->json(['type' => 1]);
        }

        $guild = DiscordGuild::query()->where('guild_id', $interaction->guildId())->first();

        if ($guild === null) {
            return $interaction->type() === DiscordInteraction::AUTOCOMPLETE
                ? response()->json(['type' => 8, 'data' => ['choices' => []]])
                : $this->private('This server isn\'t connected yet. An admin can add it from an agent\'s **Discord** panel in the app.');
        }

        return match ($interaction->type()) {
            DiscordInteraction::COMMAND => $this->command($interaction, $guild, $commands),
            DiscordInteraction::COMPONENT => $this->button($interaction, $guild, $buttons),
            DiscordInteraction::AUTOCOMPLETE => $this->autocomplete($interaction, $guild),
            default => $this->private('That isn\'t something I can do.'),
        };
    }

    private function command(DiscordInteraction $interaction, DiscordGuild $guild, ChannelCommands $commands): JsonResponse
    {
        if (! $this->isLinked($guild, $interaction->userId())) {
            return $this->private('Link your Discord account to the app first (it takes a moment): '.$this->links->url(Channel::Discord, $guild, $interaction->userId(), $interaction->userName()));
        }

        if ($interaction->commandName() === 'agents') {
            $text = match ($interaction->subcommand()) {
                'use' => 'use '.$interaction->option('agent'),
                'clear' => 'clear',
                default => 'agents',
            };
            $place = $interaction->inThread() ? (string) $interaction->parentChannelId() : $interaction->channelId();

            return $this->private($commands->run($guild, $this->discord, $interaction->userId(), $text, $place, $interaction->channelName(), '/agents'));
        }

        if (trim((string) $interaction->option('message')) === '') {
            return $this->private('Ask something: `/ask message:<your question>`.');
        }

        HandleDiscordAskJob::dispatch($interaction->payload);

        return response()->json(['type' => 5]);
    }

    private function button(DiscordInteraction $interaction, DiscordGuild $guild, ChannelButtons $buttons): JsonResponse
    {
        $value = $this->discord->buttonValue($interaction->customId());

        if ($value === null) {
            return $this->private('This button has expired.');
        }

        $outcome = $buttons->click($guild, $this->discord, $interaction->userId(), $value, "<@{$interaction->userId()}>");

        if (! $outcome->settled) {
            return $this->private(Str::contains($outcome->text, "couldn't match your account")
                ? 'Link your Discord account to the app first: '.$this->links->url(Channel::Discord, $guild, $interaction->userId(), $interaction->userName())
                : $outcome->text);
        }

        $content = $outcome->keepMessage ? trim($interaction->messageContent()."\n\n-# {$outcome->text}") : $outcome->text;

        return response()->json(['type' => 7, 'data' => [
            'content' => Str::limit($content, 1990),
            'components' => [],
            'allowed_mentions' => ['parse' => []],
        ]]);
    }

    private function autocomplete(DiscordInteraction $interaction, DiscordGuild $guild): JsonResponse
    {
        $typed = Str::lower((string) ($interaction->focusedOption()['value'] ?? ''));

        $choices = ChannelDeployment::query()
            ->onConnection($guild)
            ->where('channel', Channel::Discord)
            ->live()
            ->with('agent')
            ->get()
            ->unique('agent_id')
            ->map(fn (ChannelDeployment $deployment): string => $deployment->agent->name)
            ->filter(fn (string $name): bool => $typed === '' || str_contains(Str::lower($name), $typed))
            ->sort()
            ->take(25)
            ->map(fn (string $name): array => ['name' => Str::limit($name, 100), 'value' => Str::limit($name, 100)])
            ->values()
            ->all();

        return response()->json(['type' => 8, 'data' => ['choices' => $choices]]);
    }

    /**
     * Linked by hand: Discord has no email to match on, so there is no other way.
     */
    private function isLinked(DiscordGuild $guild, string $userId): bool
    {
        return ChannelIdentity::query()
            ->where('connection_type', $guild->getMorphClass())
            ->where('connection_id', $guild->id)
            ->where('external_user_id', $userId)
            ->whereNotNull('user_id')
            ->exists();
    }

    private function private(string $text): JsonResponse
    {
        return response()->json(['type' => 4, 'data' => ['content' => Str::limit($text, 1990), 'flags' => self::EPHEMERAL, 'allowed_mentions' => ['parse' => []]]]);
    }
}
