<?php

namespace App\Services\Channels\Teams;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\ChannelAdapter;
use App\Models\Agents\AgentAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\TeamsTenant;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use App\Services\Channels\ChannelAccountLinks;
use App\Services\Channels\ChannelReply;
use App\Services\Channels\ChannelText;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\SealedValues;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Agents in Microsoft Teams, through the platform's Teams bot: replies go
 * into the message's thread (or the 1:1 chat), as markdown text, or as an
 * Adaptive Card when there is something to click. A card's buttons submit
 * their sealed value back as a message activity (`{"sealed": …}`), which
 * `HandleTeamsActivityJob` hands to `ChannelButtons`.
 *
 * A conversation's `context` holds `service_url`, `conversation_id` and
 * `tenant_id`. Who a sender is comes from the conversation's member list,
 * looked up when their message arrives and kept for a day (`remember()`).
 */
class TeamsAdapter implements ChannelAdapter
{
    public function __construct(
        private readonly TeamsConnector $connector,
        private readonly ChatApprovalLinks $approvalLinks,
        private readonly SealedValues $sealed,
        private readonly ChannelAccountLinks $links,
    ) {}

    public function channel(): Channel
    {
        return Channel::Teams;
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

    /**
     * Keeps who `$userId` is, looked up from a conversation they wrote in.
     *
     * @param  array{email: string|null, name: string|null}  $member
     */
    public function remember(Model $connection, string $userId, array $member): void
    {
        Cache::put($this->memberKey($connection, $userId), $member, now()->addDay());
    }

    public function sender(Model $connection, string $externalUserId): ?array
    {
        $member = Cache::get($this->memberKey($connection, $externalUserId));

        return is_array($member) ? $member : null;
    }

    /**
     * Teams accounts usually match by email; when one doesn't, they link it,
     * from a 1:1 chat only: a link posted in a channel could be opened by
     * someone else, who would then be the one linked.
     */
    public function accountLinkUrl(InboundMessage $message): ?string
    {
        if (! $message->isDirect) {
            return null;
        }

        return $this->links->url(Channel::Teams, $this->connection($message->connection), $message->externalUserId, $message->context['sender_name'] ?? null);
    }

    /**
     * Teams shows the bot typing until the reply lands.
     */
    public function acknowledge(InboundMessage $message): void
    {
        try {
            $this->connector->send($message->context['service_url'], $message->context['conversation_id'], ['type' => 'typing']);
        } catch (\Throwable) {
            // Best effort.
        }
    }

    public function threadHistory(InboundMessage $message): array
    {
        return [];
    }

    public function respond(InboundMessage $message, ChannelReply $reply): string
    {
        return $this->connector->send($message->context['service_url'], $message->context['conversation_id'], $this->activity($reply));
    }

    public function post(ChannelConversation $conversation, ChannelReply $reply): string
    {
        $context = $conversation->context ?? [];

        return $this->connector->send((string) $context['service_url'], (string) $context['conversation_id'], $this->activity($reply));
    }

    public function update(ChannelConversation $conversation, string $messageId, ChannelReply $reply): void
    {
        $context = $conversation->context ?? [];

        $this->connector->update((string) $context['service_url'], (string) $context['conversation_id'], $messageId, $this->activity($reply));
    }

    public function permalink(ChannelConversation $conversation): ?string
    {
        return null;
    }

    /**
     * Plain text, unless there is something to click: then an Adaptive Card.
     *
     * @return array<string, mixed>
     */
    public function activity(ChannelReply $reply): array
    {
        $hasButtons = ($reply->approvals !== null && $reply->approvals->isNotEmpty())
            || ($reply->question !== null && $reply->question['options'] !== [])
            || $reply->choices !== [];

        if (! $hasButtons) {
            $text = $reply->footer === null ? $reply->text : "{$reply->text}\n\n_{$reply->footer}_";

            return ['type' => 'message', 'textFormat' => 'markdown', 'text' => ChannelText::cap($text, 28_000)];
        }

        return [
            'type' => 'message',
            'attachments' => [[
                'contentType' => 'application/vnd.microsoft.card.adaptive',
                'content' => $this->card($reply),
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function card(ChannelReply $reply): array
    {
        $body = [['type' => 'TextBlock', 'text' => ChannelText::cap($reply->text, 20_000), 'wrap' => true]];
        $actions = [];

        foreach ($reply->approvals ?? [] as $action) {
            /** @var AgentAction $action */
            $body[] = ['type' => 'TextBlock', 'text' => "**{$action->tool_name}**", 'wrap' => true, 'spacing' => 'Medium'];
            $body[] = ['type' => 'TextBlock', 'text' => Str::limit((string) json_encode($action->effectiveArguments(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 500), 'wrap' => true, 'fontType' => 'Monospace', 'size' => 'Small'];

            if ($action->hasNamedApprovers()) {
                $body[] = ['type' => 'TextBlock', 'text' => 'Only its named approvers can decide this one, in the app.', 'wrap' => true, 'isSubtle' => true];

                continue;
            }

            $body[] = ['type' => 'ActionSet', 'actions' => [
                $this->submit('Approve', $this->approvalLinks->value($action, ChatApprovalLinks::APPROVE), 'positive'),
                $this->submit('Reject', $this->approvalLinks->value($action, ChatApprovalLinks::REJECT), 'destructive'),
            ]];
        }

        foreach ($reply->question['options'] ?? [] as $option) {
            $actions[] = $this->submit($option, $this->sealed->seal(['kind' => 'answer', 'action_id' => (string) $reply->question['action_id'], 'answer' => $option]));
        }

        foreach ($reply->choices as $choice) {
            $actions[] = $this->submit($choice['label'], $choice['value']);
        }

        if ($actions !== []) {
            $body[] = ['type' => 'ActionSet', 'actions' => array_slice($actions, 0, 6)];
        }

        if ($reply->footer !== null) {
            $body[] = ['type' => 'TextBlock', 'text' => $reply->footer, 'wrap' => true, 'isSubtle' => true, 'size' => 'Small'];
        }

        return [
            '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
            'type' => 'AdaptiveCard',
            'version' => '1.4',
            'body' => $body,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function submit(string $title, string $sealedValue, string $style = 'default'): array
    {
        return ['type' => 'Action.Submit', 'title' => Str::limit($title, 40), 'style' => $style, 'data' => ['sealed' => $sealedValue]];
    }

    private function memberKey(Model $connection, string $userId): string
    {
        return 'teams-member:'.$connection->getKey().':'.$userId;
    }

    private function connection(Model $connection): TeamsTenant
    {
        if (! $connection instanceof TeamsTenant) {
            throw new InvalidArgumentException('Teams messages need a Teams tenant.');
        }

        return $connection;
    }
}
