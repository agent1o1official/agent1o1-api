<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Channels\AgentChannelLimit;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelLimits;
use App\Services\Channels\ChannelSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * How many credits an agent may spend a month on each channel, and how
 * many it has this month. Past its limit, the agent tells people on that
 * channel it can't answer until the month turns over.
 */
class AgentChannelLimitController extends Controller
{
    /**
     * Channels a limit can be set for: those an agent answers on.
     *
     * @var list<Channel>
     */
    private const array CHANNELS = [Channel::Slack, Channel::Email, Channel::Hosted, Channel::Teams, Channel::Discord, Channel::Telegram, Channel::Whatsapp];

    public function __construct(private readonly ChannelLimits $limits) {}

    public function index(Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        return ApiResponse::success(['limits' => $this->present($agent)]);
    }

    public function update(Request $request, Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $validated = $request->validate([
            'channel' => ['required', 'string', Rule::in(array_map(fn (Channel $channel): string => $channel->value, self::CHANNELS))],
            'monthly_credits' => ['present', 'nullable', 'integer', 'min:1', 'max:100000000'],
        ]);

        $this->limits->set($agent, Channel::from($validated['channel']), $validated['monthly_credits'] === null ? null : (int) $validated['monthly_credits']);

        return ApiResponse::success(['limits' => $this->present($agent)]);
    }

    /**
     * `platform_default` is the platform's limit for the channel, used
     * while the agent has none of its own.
     *
     * @return list<array{channel: string, monthly_credits: int|null, platform_default: int|null, spent: int, resets_at: string}>
     */
    private function present(Agent $agent): array
    {
        $limits = AgentChannelLimit::query()->where('agent_id', $agent->id)->pluck('monthly_credits', 'channel');
        $spend = $this->limits->spendByChannel($agent);
        $resetsAt = $this->limits->resetsAt()->toIso8601String();

        return array_map(fn (Channel $channel): array => [
            'channel' => $channel->value,
            'monthly_credits' => isset($limits[$channel->value]) ? (int) $limits[$channel->value] : null,
            'platform_default' => app(ChannelSettings::class)->limit($channel, 'default_monthly_credits'),
            'spent' => $spend[$channel->value] ?? 0,
            'resets_at' => $resetsAt,
        ], self::CHANNELS);
    }
}
