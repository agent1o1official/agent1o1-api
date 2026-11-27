<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\System;

use App\Http\Controllers\Api\SuperAdmin\V1\System\Concerns\ResolvesManagedChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Channels\ChannelInterest;
use App\Services\SuperAdmin\System\SuperAdminChannelSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Who looked at an agent channel that isn't out yet, and who asked to hear
 * when it is; and telling them now.
 */
class ChannelInterestController extends Controller
{
    use ResolvesManagedChannel;

    public function __construct(private readonly SuperAdminChannelSettingsService $channels) {}

    public function index(Request $request, string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);
        $query = ChannelInterest::query()->where('channel', $resolved);

        $interests = (clone $query)
            ->with(['workspace:id,name', 'user:id,name,email'])
            ->orderByDesc('last_viewed_at')
            ->paginate($this->perPage($request));

        return ApiResponse::success([
            'totals' => [
                'people' => (clone $query)->count(),
                'workspaces' => (clone $query)->distinct()->count('workspace_id'),
                'views' => (int) (clone $query)->sum('views'),
                'waiting' => (clone $query)->whereNotNull('notify_requested_at')->whereNull('notified_at')->count(),
                'notified' => (clone $query)->whereNotNull('notified_at')->count(),
            ],
            'interests' => collect($interests->items())->map(fn (ChannelInterest $interest): array => [
                'workspace' => ['id' => $interest->workspace_id, 'name' => $interest->workspace?->name],
                'user' => ['id' => $interest->user_id, 'name' => $interest->user?->name, 'email' => $interest->user?->email],
                'views' => $interest->views,
                'first_viewed_at' => $interest->first_viewed_at?->toIso8601String(),
                'last_viewed_at' => $interest->last_viewed_at?->toIso8601String(),
                'notify_requested_at' => $interest->notify_requested_at?->toIso8601String(),
                'notified_at' => $interest->notified_at?->toIso8601String(),
            ])->all(),
            'meta' => ['current_page' => $interests->currentPage(), 'last_page' => $interests->lastPage(), 'total' => $interests->total()],
        ]);
    }

    public function notify(ReasonRequest $request, string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);

        $waiting = $this->channels->notifyInterested($request->user('super-admin'), $resolved, $request->validated('reason'));

        return ApiResponse::success(['waiting' => $waiting], "Telling {$waiting} ".($waiting === 1 ? 'person' : 'people')." waiting on {$resolved->label()}, where it is open to them.");
    }
}
