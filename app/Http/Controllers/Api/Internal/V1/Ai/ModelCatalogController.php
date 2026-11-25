<?php

namespace App\Http\Controllers\Api\Internal\V1\Ai;

use App\Authorization\WorkspaceContext;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Internal\V1\Ai\ModelCatalogResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ai\ModelCatalog;
use App\Models\Workspaces\Workspace;
use App\Services\Ai\WorkspaceModelView;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The public model picker for agents/workflow "Ask AI" nodes, not
 * workspace-scoped, same as `Nodes\NodeController::globalCatalog()`. Which
 * real backend(s) actually serve an entry is never exposed here; see
 * `ModelCatalogResource` and `Services\Ai\ModelCatalogResolver`.
 *
 * `?workspace_id=` (one the caller belongs to) describes each entry from
 * that member's seat, with the sources each model can run on and the one
 * the workspace chose: see `WorkspaceModelView`. Only someone who may
 * update the workspace may change that choice (`can_choose_source`).
 */
class ModelCatalogController extends Controller
{
    public function index(Request $request)
    {
        $workspaceId = $request->query('workspace_id');
        $workspace = is_string($workspaceId) && Str::isUuid($workspaceId) ? Workspace::query()->find($workspaceId) : null;
        $role = $workspace === null ? null : WorkspaceContext::resolveRole($workspace, $request->user());
        $view = $role !== null
            ? WorkspaceModelView::forMember($workspace->id, $request->user()->id, canChooseSource: $role->has(Permission::WorkspaceUpdate))
            : WorkspaceModelView::platform();

        $catalog = ModelCatalog::query()
            ->with(['routes' => fn ($query) => $query->where('is_enabled', true), 'minPlan'])
            ->where('is_active', true)
            ->where('is_internal', false)
            ->orderBy('sort_order')
            ->orderBy('display_name')
            ->get();

        return ApiResponse::success([
            'model_catalog' => $catalog->map(fn (ModelCatalog $entry) => ModelCatalogResource::make($entry)->withView($view)),
        ]);
    }
}
