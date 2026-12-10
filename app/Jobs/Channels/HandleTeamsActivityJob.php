<?php

namespace App\Jobs\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Queue;
use App\Models\Channels\TeamsTenant;
use App\Services\Channels\ChannelButtons;
use App\Services\Channels\ChannelCommands;
use App\Services\Channels\ChannelInbox;
use App\Services\Channels\ChannelLinks;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\Teams\TeamsAdapter;
use App\Services\Channels\Teams\TeamsConnectCodes;
use App\Services\Channels\Teams\TeamsConnector;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * One activity from Teams, after its signature was checked:
 *
 * - The bot added to a team or chat: a short hello saying how to use it,
 *   or how to connect the organisation first.
 * - `connect <code>` from an organisation not yet linked: links it.
 * - A card button (`value.sealed`): handed to `ChannelButtons`.
 * - `use`/`clear`/`agents`/`help`: `ChannelCommands`.
 * - Anything else: a message for an agent, through `ChannelInbox`.
 *
 * In channels the bot only hears messages that @mention it; in a 1:1 chat,
 * every message, and those go to the default agent.
 */
class HandleTeamsActivityJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * @param  array<string, mixed>  $activity
     */
    public function __construct(public array $activity)
    {
        $this->onQueue(Queue::ChannelsInbound->value);
    }

    public function handle(TeamsConnector $connector, TeamsAdapter $adapter, TeamsConnectCodes $codes, ChannelInbox $inbox, ChannelButtons $buttons, ChannelCommands $commands): void
    {
        $activity = $this->activity;
        $serviceUrl = (string) ($activity['serviceUrl'] ?? '');
        $conversationId = (string) ($activity['conversation']['id'] ?? '');
        $tenantId = (string) ($activity['channelData']['tenant']['id'] ?? $activity['conversation']['tenantId'] ?? '');

        if ($serviceUrl === '' || $conversationId === '' || $tenantId === '') {
            return;
        }

        $say = fn (string $text): string => $connector->send($serviceUrl, $conversationId, $adapter->activity(ChannelReply::text($text)));
        $tenant = TeamsTenant::query()->where('tenant_id', $tenantId)->first();

        if (($activity['type'] ?? null) === 'conversationUpdate') {
            $this->greet($activity, $tenant, $say);

            return;
        }

        if (($activity['type'] ?? null) !== 'message' || ($activity['from']['role'] ?? null) === 'bot') {
            return;
        }

        $text = $this->withoutMentions($activity);

        if ($tenant === null) {
            $code = preg_match('/^connect\s+(\S+)$/i', $text, $match) === 1 ? $match[1] : null;
            $tenant = $code === null ? null : $codes->redeem($code, $tenantId, $serviceUrl);

            $say($tenant !== null
                ? 'Connected. Agents deployed to Teams now answer here: mention me with a question.'
                : 'This Microsoft 365 organisation isn\'t connected yet. In the app, open an agent\'s **Microsoft Teams** panel for a code, then send `connect <code>` here.');

            return;
        }

        if ($tenant->service_url !== $serviceUrl) {
            $tenant->forceFill(['service_url' => $serviceUrl])->save();
        }

        $userId = (string) ($activity['from']['aadObjectId'] ?? $activity['from']['id'] ?? '');
        $member = $connector->member($serviceUrl, $conversationId, (string) ($activity['from']['id'] ?? $userId));

        if ($member !== null) {
            $adapter->remember($tenant, $userId, $member);
        }

        if (is_string($activity['value']['sealed'] ?? null)) {
            $outcome = $buttons->click($tenant, $adapter, $userId, $activity['value']['sealed'], (string) ($activity['from']['name'] ?? 'someone'));
            $card = (string) ($activity['replyToId'] ?? '');

            $outcome->settled && $card !== ''
                ? $connector->update($serviceUrl, $conversationId, $card, $adapter->activity(ChannelReply::text($outcome->text)))
                : $say($outcome->text);

            return;
        }

        $channelId = (string) ($activity['channelData']['channel']['id'] ?? $conversationId);
        $isDirect = ($activity['conversation']['conversationType'] ?? null) === 'personal';

        if (! $isDirect && in_array(Str::lower(Str::before($text.' ', ' ')), ['use', 'clear', 'agents', 'help'], true)) {
            $say($commands->run($tenant, $adapter, $userId, $text, $channelId, null, '@'.config('channels.teams.app_name')));

            return;
        }

        $inbox->receive($this->message($tenant, $activity, $text, $userId, $channelId, $isDirect));
    }

    /**
     * @param  array<string, mixed>  $activity
     * @param  \Closure(string): string  $say
     */
    private function greet(array $activity, ?TeamsTenant $tenant, \Closure $say): void
    {
        $botId = (string) ($activity['recipient']['id'] ?? '');
        $added = collect($activity['membersAdded'] ?? [])->contains(fn (mixed $member): bool => is_array($member) && ($member['id'] ?? null) === $botId);

        if (! $added) {
            return;
        }

        $say($tenant !== null
            ? 'Hi! Mention me with a question and the agent set for this channel answers in the thread. `help` shows more.'
            : 'Hi! To use agents here, open an agent\'s **Microsoft Teams** panel in the app for a code, then send `connect <code>` here. '.ChannelLinks::home());
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    private function message(TeamsTenant $tenant, array $activity, string $text, string $userId, string $channelId, bool $isDirect): InboundMessage
    {
        $conversationId = (string) $activity['conversation']['id'];
        $activityId = (string) ($activity['id'] ?? Str::uuid());

        return new InboundMessage(
            channel: Channel::Teams,
            connection: $tenant,
            eventId: $activityId,
            externalUserId: $userId,
            place: $channelId,
            threadKey: $conversationId,
            messageRef: $activityId,
            text: $text,
            context: [
                'service_url' => (string) $activity['serviceUrl'],
                'conversation_id' => $conversationId,
                'tenant_id' => $tenant->tenant_id,
                'sender_name' => (string) ($activity['from']['name'] ?? ''),
            ],
            isDirect: $isDirect,
            startsThread: ! str_contains($conversationId, ';messageid=') || str_ends_with($conversationId, ";messageid={$activityId}"),
        );
    }

    /**
     * The text without the bot's @mention (Teams wraps it in `<at>…</at>`)
     * or any other HTML Teams adds.
     *
     * @param  array<string, mixed>  $activity
     */
    private function withoutMentions(array $activity): string
    {
        $text = (string) ($activity['text'] ?? '');
        $text = (string) preg_replace('#<at>.*?</at>#s', '', $text);

        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));
    }
}
