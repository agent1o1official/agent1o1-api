<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\System;

use App\Http\Controllers\Api\SuperAdmin\V1\System\Concerns\ResolvesManagedChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\System\ChannelBetaWorkspaceRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Channels\ChannelBetaWorkspace;
use App\Models\Channels\ChannelDeployment;
use App\Models\Workspaces\Workspace;
use App\Services\SuperAdmin\System\SuperAdminChannelSettingsService;
use Illuminate\Http\JsonResponse;

/**
 * The workspaces let into an agent channel while it is in beta.
 */
class ChannelBetaWorkspaceController extends Controller
{
    use ResolvesManagedChannel;

    public function __construct(private readonly SuperAdminChannelSettingsService $channels) {}

    public function index(string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);

        $rows = ChannelBetaWorkspace::query()
            ->where('channel', $resolved)
            ->with(['workspace:id,name,slug', 'adder:id,name,email'])
            ->latest()
            ->get();

        $deployments = ChannelDeployment::query()
            ->where('channel', $resolved)
            ->where('enabled', true)
            ->whereIn('workspace_id', $rows->pluck('workspace_id'))
            ->selectRaw('workspace_id, count(*) as aggregate')
            ->groupBy('workspace_id')
            ->pluck('aggregate', 'workspace_id');

        return ApiResponse::success([
            'workspaces' => $rows->map(fn (ChannelBetaWorkspace $row): array => [
                'workspace_id' => $row->workspace_id,
                'name' => $row->workspace?->name,
                'slug' => $row->workspace?->slug,
                'note' => $row->note,
                'deployments' => (int) ($deployments[$row->workspace_id] ?? 0),
                'added_by' => $row->adder?->email,
                'added_at' => $row->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function store(ChannelBetaWorkspaceRequest $request, string $channel): JsonResponse
    {
        $resolved = $this->managedChannel($channel);
        $workspace = Workspace::query()->findOrFail($request->validated('workspace_id'));

        $this->channels->addBetaWorkspace(
            $request->user('super-admin'),
            $resolved,
            $workspace,
            $request->validated('note'),
            $request->validated('reason'),
            $request->validated('notify', 'in_app'),
        );

        return ApiResponse::created(null, "{$workspace->name} is in the {$resolved->label()} beta.");
    }

    public function destroy(ChannelBetaWorkspaceRequest $request, string $channel, Workspace $workspace): JsonResponse
    {
        $resolved = $this->managedChannel($channel);

        $this->channels->removeBetaWorkspace(
            $request->user('super-admin'),
            $resolved,
            $workspace,
            $request->validated('reason'),
            $request->validated('notify', 'in_app'),
        );

        return ApiResponse::success(null, "{$workspace->name} is out of the {$resolved->label()} beta.");
    }
}
