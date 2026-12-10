<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Channels\ChannelInterest;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelAvailability;
use App\Services\Channels\ChannelSettings;
use App\Services\Channels\Email\AgentEmailAddresses;
use App\Services\Channels\Hosted\HostedPages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What the agent channels look like for this workspace: each channel's
 * state (available, maintenance, coming soon, upgrade required, paused or
 * hidden), with its badge, copy and order from the super admin, and
 * whether the signed-in person asked to hear when it arrives. Also, for
 * their setup panels, whether inbound mail is set up and on which domain,
 * and where pages live and how much they may answer.
 */
class ChannelOptionsController extends Controller
{
    public function __invoke(Request $request, Workspace $workspace, AgentEmailAddresses $addresses, HostedPages $pages, ChannelAvailability $availability, ChannelSettings $settings): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);

        $waiting = ChannelInterest::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $request->user()?->id)
            ->whereNotNull('notify_requested_at')
            ->whereNull('notified_at')
            ->pluck('channel')
            ->map(fn (Channel $channel): string => $channel->value)
            ->all();

        $channels = [];
        $position = 0;

        foreach ($availability->forWorkspace($workspace) as $value => $result) {
            $setting = $settings->for($result->channel);

            $channels[$value] = [
                ...$result->toArray(),
                'sort_order' => $position++,
                'tagline' => $setting->tagline,
                'planned' => $setting->planned ?? [],
                'notify_requested' => in_array($value, $waiting, true),
            ];
        }

        return ApiResponse::success([
            'channels' => $channels,
            'email' => [
                'available' => filled(config('assistant.channels.email.inbound_token')),
                'domain' => $addresses->domain(),
            ],
            'hosted' => [
                'base_url' => rtrim($pages->url(''), '/').'/',
                'daily_message_limit' => (int) $settings->limit(Channel::Hosted, 'daily_message_limit'),
            ],
        ]);
    }
}
