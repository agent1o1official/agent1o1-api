<?php

namespace App\Services\SuperAdmin\System;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Billing\CreditTransactionType;
use App\Enums\Channels\ChannelMessageDirection;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelInterest;
use App\Models\Channels\ChannelMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * How much each agent channel is used, for the super admin's channel
 * pages: workspaces and agents on it, deployments the platform has paused,
 * messages in and out against the 30 days before, credits this month, and
 * the people waiting on it. Cached for a few minutes.
 */
class ChannelAdoption
{
    private const int CACHE_SECONDS = 600;

    /**
     * @return array<string, array{workspaces: int, agents: int, deployments: int, paused_deployments: int, messages_30d: array{inbound: int, outbound: int}, messages_prev_30d: array{inbound: int, outbound: int}, conversations_30d: int, credits_this_month: int, interest: array{workspaces: int, views: int, waiting: int}}>
     */
    public function summary(): array
    {
        return Cache::remember('channel-adoption:summary', self::CACHE_SECONDS, function (): array {
            $now = now();
            $deployments = ChannelDeployment::query()->where('enabled', true)->whereHas('agent')
                ->selectRaw('channel, count(*) as deployments, count(distinct workspace_id) as workspaces, count(distinct agent_id) as agents')
                ->groupBy('channel')->get()->keyBy(fn (ChannelDeployment $row): string => $row->channel->value);
            $live = ChannelDeployment::query()->live()->selectRaw('channel, count(*) as aggregate')->groupBy('channel')->pluck('aggregate', 'channel');
            $current = $this->messageCounts($now->copy()->subDays(30), $now);
            $previous = $this->messageCounts($now->copy()->subDays(60), $now->copy()->subDays(30));
            $conversations = ChannelConversation::query()->where('last_inbound_at', '>=', $now->copy()->subDays(30))
                ->selectRaw('channel, count(*) as aggregate')->groupBy('channel')->pluck('aggregate', 'channel');
            $credits = $this->creditsThisMonth();
            $interest = ChannelInterest::query()
                ->selectRaw('channel, count(distinct workspace_id) as workspaces, sum(views) as views, sum(case when notify_requested_at is not null and notified_at is null then 1 else 0 end) as waiting')
                ->groupBy('channel')->get()->keyBy(fn (ChannelInterest $row): string => $row->channel->value);

            $summary = [];

            foreach (Channel::external() as $channel) {
                $key = $channel->value;
                $row = $deployments->get($key);
                $total = (int) ($row?->getAttribute('deployments') ?? 0);

                $summary[$key] = [
                    'workspaces' => (int) ($row?->getAttribute('workspaces') ?? 0),
                    'agents' => (int) ($row?->getAttribute('agents') ?? 0),
                    'deployments' => $total,
                    'paused_deployments' => max(0, $total - (int) ($live[$key] ?? 0)),
                    'messages_30d' => $current[$key] ?? ['inbound' => 0, 'outbound' => 0],
                    'messages_prev_30d' => $previous[$key] ?? ['inbound' => 0, 'outbound' => 0],
                    'conversations_30d' => (int) ($conversations[$key] ?? 0),
                    'credits_this_month' => (int) ($credits[$key] ?? 0),
                    'interest' => [
                        'workspaces' => (int) ($interest->get($key)?->getAttribute('workspaces') ?? 0),
                        'views' => (int) ($interest->get($key)?->getAttribute('views') ?? 0),
                        'waiting' => (int) ($interest->get($key)?->getAttribute('waiting') ?? 0),
                    ],
                ];
            }

            return $summary;
        });
    }

    /**
     * Messages in and out on the channel each day for the last `$days` days.
     *
     * @return list<array{date: string, inbound: int, outbound: int}>
     */
    public function daily(Channel $channel, int $days = 30): array
    {
        $since = now()->subDays($days - 1)->startOfDay();

        $rows = ChannelMessage::query()
            ->where('channel', $channel)
            ->where('created_at', '>=', $since)
            ->where('idempotency_key', 'not like', '%:turn')
            ->selectRaw('date(created_at) as day, direction, count(*) as aggregate')
            ->groupBy('day', 'direction')
            ->get();

        $series = [];

        for ($day = $since->copy(); $day->lte(now()); $day->addDay()) {
            $series[$day->toDateString()] = ['date' => $day->toDateString(), 'inbound' => 0, 'outbound' => 0];
        }

        foreach ($rows as $row) {
            $date = Carbon::parse((string) $row->getAttribute('day'))->toDateString();

            if (isset($series[$date])) {
                $series[$date][$row->direction->value] += (int) $row->getAttribute('aggregate');
            }
        }

        return array_values($series);
    }

    /**
     * @return array<string, array{inbound: int, outbound: int}>
     */
    private function messageCounts(Carbon $from, Carbon $to): array
    {
        $counts = [];

        ChannelMessage::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->where('idempotency_key', 'not like', '%:turn')
            ->selectRaw('channel, direction, count(*) as aggregate')
            ->groupBy('channel', 'direction')
            ->get()
            ->each(function (ChannelMessage $row) use (&$counts): void {
                $channel = $row->channel->value;
                $counts[$channel] ??= ['inbound' => 0, 'outbound' => 0];
                $counts[$channel][$row->direction === ChannelMessageDirection::Inbound ? 'inbound' : 'outbound'] += (int) $row->getAttribute('aggregate');
            });

        return $counts;
    }

    /**
     * Credits charged this calendar month for agent turns that started on
     * each channel, across every workspace.
     *
     * @return array<string, int>
     */
    private function creditsThisMonth(): array
    {
        return DB::table('credit_transactions')
            ->join('agent_messages', 'agent_messages.id', '=', 'credit_transactions.source_id')
            ->join('agent_sessions', 'agent_sessions.id', '=', 'agent_messages.agent_session_id')
            ->where('credit_transactions.source_type', CreditTransactionType::AgentStep->value)
            ->where('credit_transactions.created_at', '>=', Carbon::now('UTC')->startOfMonth())
            ->whereNotIn('agent_sessions.origin', [Channel::Web->value, Channel::Api->value])
            ->groupBy('agent_sessions.origin')
            ->selectRaw('agent_sessions.origin as origin, SUM(credit_transactions.credits) as credits')
            ->pluck('credits', 'origin')
            ->map(fn (mixed $credits): int => (int) $credits)
            ->all();
    }
}
