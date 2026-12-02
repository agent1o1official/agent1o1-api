<?php

namespace App\Http\Controllers\Api\Internal\V1\Runs;

use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Runs\ShareRunRequest;
use App\Http\Resources\Api\Internal\V1\Runs\RunShareResource;
use App\Http\Responses\ApiResponse;
use App\Models\Runs\Run;
use App\Models\Workspaces\Workspace;
use App\Services\Runs\RunShares;

/**
 * A run's public link, from inside its workspace: see it, turn it on or
 * change what it shows, and take it down. Seeing it needs only `RunView`;
 * changing it needs `RunShare`, since it puts the run in front of anyone
 * with the link.
 */
class RunShareController extends Controller
{
    public function __construct(private readonly RunShares $shares) {}

    public function show(Workspace $workspace, Run $run)
    {
        $this->requirePermission(Permission::RunView);
        $this->ensureBelongsToWorkspace($workspace, $run);

        $share = $run->share()->first();

        return ApiResponse::success([
            'share' => $share !== null ? RunShareResource::make($share) : null,
            'can_share' => $this->shares->canShare($run),
            'can_remove_branding' => $this->shares->canRemoveBranding($run),
            'expiry_days' => RunShares::EXPIRY_DAYS,
        ]);
    }

    public function update(ShareRunRequest $request, Workspace $workspace, Run $run)
    {
        $this->requirePermission(Permission::RunShare);
        $this->ensureBelongsToWorkspace($workspace, $run);

        if (! $this->shares->canShare($run)) {
            return ApiResponse::error('Only a workflow run or an agent reply can be shared, not a step inside one.', 422);
        }

        $share = $this->shares->share($run, $request->user(), $request->validated());

        return ApiResponse::success(['share' => RunShareResource::make($share)], 'Link ready.');
    }

    public function destroy(Workspace $workspace, Run $run)
    {
        $this->requirePermission(Permission::RunShare);
        $this->ensureBelongsToWorkspace($workspace, $run);

        $share = $run->share()->first();

        if ($share !== null) {
            $this->shares->revoke($share);
        }

        return ApiResponse::success(['share' => $share !== null ? RunShareResource::make($share->refresh()) : null], 'Link turned off.');
    }
}
