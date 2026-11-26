<?php

namespace App\Services\SuperAdmin\System;

use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Models\Channels\DiscordGuild;
use App\Models\Channels\SlackAppConnection;
use App\Models\Channels\TeamsTenant;
use App\Models\Channels\TelegramBot;
use App\Models\Channels\WhatsAppNumber;
use App\Services\Channels\ChannelDoctor;
use Illuminate\Support\Collection;

/**
 * How agents are doing on Slack, email, Teams, Discord, Telegram, WhatsApp
 * and hosted pages across the platform: messages in and out over a recent
 * window, replies that failed to send and why, what is connected, and
 * whether each channel is configured here (`ChannelDoctor`). Read by the
 * admin panel's Channel health page.
 */
class ChannelHealth
{
    private const int RECENT_FAILURES = 25;

    public function __construct(private readonly ChannelDoctor $doctor) {}

    /**
     * @return array<string, mixed>
     */
    public function report(int $windowHours = 24): array
    {
        $since = now()->subHours($windowHours);

        $counts = ChannelMessage::query()
            ->where('created_at', '>=', $since)
            ->where('idempotency_key', 'not like', '%:turn')
            ->selectRaw('channel, direction, status, count(*) as aggregate')
            ->groupBy('channel', 'direction', 'status')
            ->get()
            ->groupBy(fn (ChannelMessage $row): string => $row->channel->value);

        $active = ChannelConversation::query()
            ->where('last_inbound_at', '>=', $since)
            ->selectRaw('channel, count(*) as aggregate')
            ->groupBy('channel')
            ->pluck('aggregate', 'channel');

        $deployments = ChannelDeployment::query()
            ->where('enabled', true)
            ->selectRaw('channel, count(*) as aggregate')
            ->groupBy('channel')
            ->pluck('aggregate', 'channel');

        return [
            'window_hours' => $windowHours,
            'channels' => collect($this->doctor->checks())->map(fn (array $check): array => [
                ...$check,
                'deployments' => (int) ($deployments[$check['channel']] ?? 0),
                'active_conversations' => (int) ($active[$check['channel']] ?? 0),
                'inbound' => $this->statusCounts($counts->get($check['channel'], collect()), ChannelMessageDirection::Inbound),
                'outbound' => $this->statusCounts($counts->get($check['channel'], collect()), ChannelMessageDirection::Outbound),
            ])->all(),
            'connections' => [
                'slack_workspaces' => AssistantSlackInstall::query()->count(),
                'agent_slack_apps' => SlackAppConnection::query()->whereNotNull('connected_at')->count(),
                'teams_tenants' => TeamsTenant::query()->count(),
                'discord_servers' => DiscordGuild::query()->count(),
                'telegram_bots' => TelegramBot::query()->whereNotNull('connected_at')->count(),
                'whatsapp_numbers' => WhatsAppNumber::query()->whereNotNull('connected_at')->count(),
            ],
            'queued_messages' => ChannelConversation::query()->whereNotNull('queued_messages')->count(),
            'recent_failures' => ChannelMessage::query()
                ->where('direction', ChannelMessageDirection::Outbound)
                ->where('status', ChannelMessageStatus::Failed)
                ->where('updated_at', '>=', $since)
                ->with('conversation:id,workspace_id,deployment_id')
                ->latest('updated_at')
                ->limit(self::RECENT_FAILURES)
                ->get()
                ->map(fn (ChannelMessage $message): array => [
                    'id' => $message->id,
                    'channel' => $message->channel->value,
                    'workspace_id' => $message->conversation?->workspace_id,
                    'error' => $message->error,
                    'attempts' => $message->attempts,
                    'failed_at' => $message->updated_at?->toIso8601String(),
                ])
                ->all(),
            'problems' => $this->doctor->platformProblems(),
        ];
    }

    /**
     * @param  Collection<int, ChannelMessage>  $rows
     * @return array<string, int>
     */
    private function statusCounts(Collection $rows, ChannelMessageDirection $direction): array
    {
        $statuses = $direction === ChannelMessageDirection::Inbound
            ? [ChannelMessageStatus::Received, ChannelMessageStatus::Handled, ChannelMessageStatus::Ignored]
            : [ChannelMessageStatus::Pending, ChannelMessageStatus::Sent, ChannelMessageStatus::Failed];

        $counts = array_fill_keys(array_map(fn (ChannelMessageStatus $status): string => $status->value, $statuses), 0);

        foreach ($rows as $row) {
            if ($row->direction === $direction && array_key_exists($row->status->value, $counts)) {
                $counts[$row->status->value] += (int) $row->getAttribute('aggregate');
            }
        }

        return $counts;
    }
}
