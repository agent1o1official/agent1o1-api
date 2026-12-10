<?php

namespace App\Services\Channels\Discord;

use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Toolbox\Integrations\Web\LinkClient;
use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\DownloadsFiles;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\DiscordGuild;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use App\Services\Channels\ButtonIds;
use App\Services\Channels\ChannelAccountLinks;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelFile;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ChannelText;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\SealedValues;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Agents in Discord, through the platform's Discord app and its `/ask`
 * command. Discord shows "thinking…" for the deferred command; the first
 * post fills in that reply (`@original`) and, in a channel, starts a thread
 * on it, which becomes the conversation: `/ask` in the thread carries on.
 * Later posts go into the thread as the bot. A reply can be edited through
 * the command's own webhook for 15 minutes; after that it is posted anew.
 *
 * Buttons carry a short id (`ButtonIds`: Discord allows 100 characters)
 * standing for the sealed value.
 *
 * Discord has no email to match people on: they link their account once
 * (`ChannelAccountLinks`).
 *
 * A conversation's `context` holds `interaction_token`, `token_expires`,
 * `channel_id`, `thread_id` (once started) and `original_used`.
 */
class DiscordAdapter implements ChannelAdapter, DownloadsFiles
{
    /** A long reply is split into messages this long, under Discord's 2,000. */
    private const int PART_CHARS = 1900;

    public function __construct(
        private readonly DiscordApi $discord,
        private readonly ChatApprovalLinks $approvalLinks,
        private readonly SealedValues $sealed,
        private readonly ChannelAccountLinks $links,
        private readonly ButtonIds $buttonIds,
    ) {}

    public function channel(): Channel
    {
        return Channel::Discord;
    }

    public function canEdit(): bool
    {
        return true;
    }

    public function canShowButtons(): bool
    {
        return true;
    }

    public function answersStrangers(): bool
    {
        return true;
    }

    public function sender(Model $connection, string $externalUserId): ?array
    {
        return null;
    }

    public function accountLinkUrl(InboundMessage $message): ?string
    {
        return $this->links->url(Channel::Discord, $this->connection($message->connection), $message->externalUserId, $message->context['sender_name'] ?? null);
    }

    public function acknowledge(InboundMessage $message): void
    {
        // The deferred command already shows "thinking…".
    }

    public function threadHistory(InboundMessage $message): array
    {
        return [];
    }

    public function respond(InboundMessage $message, ChannelReply $reply): string
    {
        return $this->discord->editInteractionReply($message->context['interaction_token'], $this->message($reply));
    }

    /**
     * The first message answers the slash command (its original reply)
     * while that's still unused; the rest go into the conversation's thread.
     */
    public function post(ChannelConversation $conversation, ChannelReply $reply): string
    {
        return (string) $reply->sentParts()->each($this->messages($reply), function (array $message, int $index) use ($conversation): string {
            $context = $conversation->context ?? [];

            if ($index === 0 && ! ($context['original_used'] ?? false) && $this->tokenValid($context)) {
                return $this->answerCommand($conversation, $message);
            }

            return $this->discord->postMessage($this->target($conversation), $message);
        });
    }

    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        $reply->sentParts()->each($this->messages($reply), function (array $message, int $index) use ($conversation, $messageId): string {
            $context = $conversation->context ?? [];

            if ($index === 0 && $this->tokenValid($context)) {
                $this->discord->editInteractionReply((string) $context['interaction_token'], $message, $messageId);

                return $messageId;
            }

            return $this->discord->postMessage($this->target($conversation), $message);
        });
    }

    /**
     * Uses the slash command's original reply for `$message`. In a channel,
     * that reply starts the conversation's thread.
     *
     * @param  array<string, mixed>  $message
     */
    private function answerCommand(ChannelConversation $conversation, array $message): string
    {
        $context = $conversation->context ?? [];

        $messageId = $this->discord->editInteractionReply((string) $context['interaction_token'], $message);
        $context['original_used'] = true;

        if (empty($context['thread_id']) && ($context['start_thread'] ?? false)) {
            $context['thread_id'] = $this->discord->startThread((string) $context['channel_id'], $messageId, (string) ($context['thread_name'] ?? 'Conversation'));
            $conversation->thread_key = $context['thread_id'];
        }

        $conversation->forceFill(['context' => $context])->save();

        return $messageId;
    }

    /**
     * Where the conversation's messages go: its thread, else its channel.
     */
    private function target(ChannelConversation $conversation): string
    {
        $context = $conversation->context ?? [];

        return (string) ($context['thread_id'] ?? $context['channel_id']);
    }

    public function permalink(ChannelConversation $conversation): ?string
    {
        $context = $conversation->context ?? [];

        return isset($context['guild_id'], $context['channel_id'])
            ? "https://discord.com/channels/{$context['guild_id']}/".($context['thread_id'] ?? $context['channel_id'])
            : null;
    }

    /**
     * The sealed value a short button id stands for.
     */
    public function buttonValue(string $customId): ?string
    {
        return $this->buttonIds->resolve($customId);
    }

    /**
     * The reply as one message, cut to what a message holds: for the short
     * things said outside a conversation.
     *
     * @return array<string, mixed>
     */
    public function message(ChannelReply $reply): array
    {
        [$content, $components] = $this->render($reply);

        return ['content' => ChannelText::cap($content, DiscordApi::MAX_CONTENT), 'components' => $components, 'allowed_mentions' => ['parse' => []]];
    }

    /**
     * The reply as however many messages its text needs, the buttons on
     * the last.
     *
     * @return non-empty-list<array<string, mixed>>
     */
    private function messages(ChannelReply $reply): array
    {
        [$content, $components] = $this->render($reply);

        $parts = ChannelText::parts($content, self::PART_CHARS);
        $last = array_key_last($parts);

        return array_map(fn (string $part, int $index): array => [
            'content' => $part,
            'components' => $index === $last ? $components : [],
            'allowed_mentions' => ['parse' => []],
        ], $parts, array_keys($parts));
    }

    /**
     * @return array{0: string, 1: list<array<string, mixed>>} the text and its button rows
     */
    private function render(ChannelReply $reply): array
    {
        $content = $reply->footer === null ? $reply->text : "{$reply->text}\n\n-# {$reply->footer}";
        $rows = [];

        foreach ($reply->approvals ?? [] as $action) {
            /** @var AgentAction $action */
            $content .= "\n\n**{$action->tool_name}**";

            if ($action->hasNamedApprovers()) {
                $content .= ' (only its named approvers can decide this one, in the app)';

                continue;
            }

            $rows[] = [
                $this->button('Approve', 3, $this->approvalLinks->value($action, ChatApprovalLinks::APPROVE)),
                $this->button('Reject', 4, $this->approvalLinks->value($action, ChatApprovalLinks::REJECT)),
            ];
        }

        $options = array_map(fn (string $option): array => $this->button($option, 2, $this->sealed->seal([
            'kind' => 'answer', 'action_id' => (string) $reply->question['action_id'], 'answer' => $option,
        ])), $reply->question['options'] ?? []);

        $choices = array_map(fn (array $choice): array => $this->button($choice['label'], 2, $choice['value']), $reply->choices);

        foreach (array_chunk([...$options, ...$choices], 5) as $row) {
            $rows[] = $row;
        }

        return [$content, array_map(fn (array $row): array => ['type' => 1, 'components' => $row], array_slice($rows, 0, 5))];
    }

    /**
     * @return array<string, mixed>
     */
    private function button(string $label, int $style, string $sealedValue): array
    {
        return ['type' => 2, 'style' => $style, 'label' => Str::limit($label, 75), 'custom_id' => $this->buttonIds->for($sealedValue, 'discord')];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function tokenValid(array $context): bool
    {
        return filled($context['interaction_token'] ?? null) && (int) ($context['token_expires'] ?? 0) > time() + 30;
    }

    /**
     * A file attached to `/ask`, from Discord's CDN (signed, short-lived
     * URLs; nothing else is fetched).
     */
    public function download(Model $connection, ChannelFile $file): string
    {
        $host = (string) parse_url($file->ref, PHP_URL_HOST);

        if (parse_url($file->ref, PHP_URL_SCHEME) !== 'https' || ! in_array($host, ['cdn.discordapp.com', 'media.discordapp.net'], true)) {
            throw new ChannelApiException('discord', 'attachment', 'invalid_url');
        }

        $response = LinkClient::withToken('')->withTimeout(20)->withoutRedirects()->send('GET', $file->ref);

        if (! $response->successful()) {
            throw new ChannelApiException('discord', 'attachment', "http_{$response->status()}");
        }

        return $response->body();
    }

    private function connection(Model $connection): DiscordGuild
    {
        if (! $connection instanceof DiscordGuild) {
            throw new InvalidArgumentException('Discord messages need a Discord server.');
        }

        return $connection;
    }
}
