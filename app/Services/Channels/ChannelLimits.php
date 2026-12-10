<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Agents\Agent;
use App\Models\Channels\AgentChannelLimit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * How much an agent may spend, and has spent, answering on each channel
 * this calendar month (UTC). Spend is what its turns in conversations
 * started from that channel were charged (`agent_step` credits).
 */
class ChannelLimits
{
    /**
     * Whether the agent has used up its month on the channel.
     */
    public function reached(Agent $agent, Channel $channel): bool
    {
        $limit = $this->limitFor($agent, $channel);

        return $limit !== null && $this->spent($agent, $channel) >= $limit;
    }

    /**
     * The agent's monthly credit limit on the channel: its own, else the
     * platform's default for the channel (`ChannelSettings`), else none.
     */
    public function limitFor(Agent $agent, Channel $channel): ?int
    {
        $own = AgentChannelLimit::query()
            ->where('agent_id', $agent->id)
            ->where('channel', $channel)
            ->value('monthly_credits');

        return $own !== null ? (int) $own : app(ChannelSettings::class)->limit($channel, 'default_monthly_credits');
    }

    /**
     * Credits spent this month on the channel.
     */
    public function spent(Agent $agent, Channel $channel): int
    {
        return (int) ($this->spendByChannel($agent)[$channel->value] ?? 0);
    }

    /**
     * Credits spent this month on each channel, by channel value.
     *
     * @return array<string, int>
     */
    public function spendByChannel(Agent $agent): array
    {
        return DB::table('credit_transactions')
            ->join('agent_messages', 'agent_messages.id', '=', 'credit_transactions.source_id')
            ->join('agent_sessions', 'agent_sessions.id', '=', 'agent_messages.agent_session_id')
            ->where('credit_transactions.workspace_id', $agent->workspace_id)
            ->where('credit_transactions.source_type', CreditTransactionType::AgentStep->value)
            ->where('credit_transactions.created_at', '>=', $this->monthStart())
            ->where('agent_sessions.agent_id', $agent->id)
            ->whereNotIn('agent_sessions.origin', [Channel::Web->value, Channel::Api->value])
            ->groupBy('agent_sessions.origin')
            ->selectRaw('agent_sessions.origin as origin, SUM(credit_transactions.credits) as credits')
            ->pluck('credits', 'origin')
            ->map(fn (mixed $credits): int => (int) $credits)
            ->all();
    }

    /**
     * Sets (or, with null, removes) the agent's monthly limit on a channel.
     */
    public function set(Agent $agent, Channel $channel, ?int $monthlyCredits): void
    {
        if ($monthlyCredits === null) {
            AgentChannelLimit::query()->where('agent_id', $agent->id)->where('channel', $channel)->delete();

            return;
        }

        AgentChannelLimit::query()->updateOrCreate(
            ['agent_id' => $agent->id, 'channel' => $channel],
            ['workspace_id' => $agent->workspace_id, 'monthly_credits' => $monthlyCredits],
        );
    }

    public function resetsAt(): Carbon
    {
        return $this->monthStart()->addMonth();
    }

    private function monthStart(): Carbon
    {
        return Carbon::now('UTC')->startOfMonth();
    }
}
