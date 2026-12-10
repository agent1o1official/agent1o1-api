<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelAvailabilityState;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Channels\ChannelInterest;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Someone opened a channel that isn't out yet: counted, for the super
 * admin's view of what people want next, and with `notify` they ask to
 * hear when it is (or, `false`, stop asking).
 */
class ChannelInterestController extends Controller
{
    public function __invoke(Request $request, Workspace $workspace, string $channel, ChannelAvailability $availability): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);

        $resolved = Channel::tryFrom($channel);
        abort_if($resolved === null || ! $resolved->isExternal(), 404, 'No such channel.');

        $validated = $request->validate(['notify' => ['sometimes', 'boolean']]);

        abort_unless(
            $availability->for($workspace, $resolved, false)->state === ChannelAvailabilityState::ComingSoon,
            422,
            "{$resolved->label()} isn't coming soon here.",
        );

        $interest = ChannelInterest::query()->firstOrNew([
            'channel' => $resolved,
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
        ]);

        $interest->views = ($interest->views ?? 0) + 1;
        $interest->first_viewed_at ??= now();
        $interest->last_viewed_at = now();

        if (array_key_exists('notify', $validated)) {
            $interest->notify_requested_at = $validated['notify'] ? ($interest->notify_requested_at ?? now()) : null;
            $interest->notified_at = $validated['notify'] ? $interest->notified_at : null;
        }

        $interest->save();

        return ApiResponse::success(['notify_requested' => $interest->notify_requested_at !== null && $interest->notified_at === null]);
    }
}
